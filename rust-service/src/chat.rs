use axum::extract::{Path, State};
use axum::http::StatusCode;
use axum::Json;
use chrono::NaiveDateTime;
use serde::Deserialize;
use sqlx::Row;

use crate::models::{
    ChatSessionResponse, CreateMessageRequest, EnsureChatSessionRequest, MessageResponse,
    SessionListMeta, SessionListResponse, SessionSummary,
};
use crate::AppState;

pub type ChatError = (StatusCode, Json<serde_json::Value>);

#[derive(Deserialize, Clone)]
pub struct ListQuery {
    pub page: Option<i64>,
    pub per_page: Option<i64>,
}

fn db_error(e: sqlx::Error) -> ChatError {
    (
        StatusCode::INTERNAL_SERVER_ERROR,
        Json(serde_json::json!({ "message": format!("Database error: {}", e) })),
    )
}

pub async fn ensure_session(
    State(state): State<AppState>,
    Json(body): Json<EnsureChatSessionRequest>,
) -> Result<Json<ChatSessionResponse>, ChatError> {
    let session_id_i64: Option<i64> = body
        .session_id
        .as_deref()
        .and_then(|s| s.parse::<i64>().ok())
        .filter(|v| *v > 0);

    let customer_name = body
        .customer_name
        .map(|c| c.trim().to_string())
        .filter(|c| !c.is_empty())
        .unwrap_or_else(|| "Pengunjung".to_string());

    let session_id: i64;
    let mut messages: Vec<MessageResponse> = Vec::new();

    if let Some(id) = session_id_i64 {
        let row = sqlx::query("SELECT id FROM chat_sessions WHERE id = ?")
            .bind(id)
            .fetch_optional(&state.db)
            .await;

        match row {
            Ok(Some(r)) => {
                session_id = r.get::<i64, _>("id");
                messages = list_messages_for(&state, session_id).await?;
            }
            _ => {
                session_id = create_session(&state, &customer_name, body.user_id).await?;
            }
        }
    } else {
        session_id = create_session(&state, &customer_name, body.user_id).await?;
    }

    Ok(Json(ChatSessionResponse {
        session_id: session_id.to_string(),
        messages,
    }))
}

async fn create_session(
    state: &AppState,
    customer_name: &str,
    user_id: Option<i64>,
) -> Result<i64, ChatError> {
    sqlx::query("INSERT INTO chat_sessions (customer_name, user_id) VALUES (?, ?)")
        .bind(customer_name)
        .bind(user_id)
        .execute(&state.db)
        .await
        .map_err(db_error)?;

    let row = sqlx::query("SELECT LAST_INSERT_ID() AS id")
        .fetch_one(&state.db)
        .await
        .map_err(db_error)?;

    Ok(row.get::<i64, _>("id"))
}

pub async fn list_messages(
    State(state): State<AppState>,
    Path(session_id): Path<i64>,
) -> Result<Json<ChatSessionResponse>, ChatError> {
    let messages = list_messages_for(&state, session_id).await?;
    Ok(Json(ChatSessionResponse {
        session_id: session_id.to_string(),
        messages,
    }))
}

async fn list_messages_for(
    state: &AppState,
    session_id: i64,
) -> Result<Vec<MessageResponse>, ChatError> {
    let rows = sqlx::query(
        "SELECT id, message, is_admin, created_at FROM chat_messages WHERE chat_session_id = ? ORDER BY created_at ASC, id ASC",
    )
    .bind(session_id)
    .fetch_all(&state.db)
    .await
    .map_err(db_error)?;

    let mut messages = Vec::new();
    for row in rows {
        let created_at: NaiveDateTime = row.get("created_at");
        messages.push(MessageResponse {
            id: row.get::<i64, _>("id"),
            message: row.get("message"),
            is_admin: row.get("is_admin"),
            created_at: crate::models::format_hhmm(&created_at),
        });
    }

    Ok(messages)
}

pub async fn create_message(
    State(state): State<AppState>,
    Path(session_id): Path<i64>,
    Json(body): Json<CreateMessageRequest>,
) -> Result<Json<MessageResponse>, ChatError> {
    let result = sqlx::query(
        "INSERT INTO chat_messages (chat_session_id, user_id, message, is_admin) VALUES (?, ?, ?, ?)",
    )
    .bind(session_id)
    .bind(body.user_id)
    .bind(&body.message)
    .bind(body.is_admin)
    .execute(&state.db)
    .await
    .map_err(db_error)?;

    sqlx::query("UPDATE chat_sessions SET updated_at = NOW() WHERE id = ?")
        .bind(session_id)
        .execute(&state.db)
        .await
        .map_err(db_error)?;

    Ok(Json(MessageResponse {
        id: result.last_insert_id() as i64,
        message: body.message,
        is_admin: body.is_admin,
        created_at: crate::models::format_hhmm(&chrono::Utc::now().naive_utc()),
    }))
}

pub async fn delete_session(
    State(state): State<AppState>,
    Path(session_id): Path<i64>,
) -> Result<Json<serde_json::Value>, ChatError> {
    sqlx::query("DELETE FROM chat_sessions WHERE id = ?")
        .bind(session_id)
        .execute(&state.db)
        .await
        .map_err(db_error)?;

    Ok(Json(serde_json::json!({ "message": "OK" })))
}

pub async fn list_sessions(
    State(state): State<AppState>,
    axum::extract::Query(query): axum::extract::Query<ListQuery>,
) -> Result<Json<SessionListResponse>, ChatError> {
    let page = query.page.unwrap_or(1).max(1);
    let per_page = query.per_page.unwrap_or(20).clamp(1, 100);
    let offset = (page - 1) * per_page;

    let rows = sqlx::query(
        "SELECT s.id, s.customer_name, s.user_id, s.updated_at,
                (SELECT COUNT(*) FROM chat_messages m WHERE m.chat_session_id = s.id) AS messages_count,
                (SELECT m.message FROM chat_messages m WHERE m.chat_session_id = s.id ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS last_message,
                (SELECT m.created_at FROM chat_messages m WHERE m.chat_session_id = s.id ORDER BY m.created_at DESC, m.id DESC LIMIT 1) AS last_message_at
         FROM chat_sessions s
         ORDER BY s.updated_at DESC
         LIMIT ? OFFSET ?",
    )
    .bind(per_page)
    .bind(offset)
    .fetch_all(&state.db)
    .await
    .map_err(db_error)?;

    let total_row = sqlx::query("SELECT COUNT(*) AS total FROM chat_sessions")
        .fetch_one(&state.db)
        .await
        .map_err(db_error)?;
    let total: i64 = total_row.get("total");

    let last_page = if per_page > 0 {
        (total + per_page - 1) / per_page
    } else {
        0
    };

    let data = rows
        .iter()
        .map(|row| SessionSummary {
            id: row.get::<i64, _>("id"),
            customer_name: row.get("customer_name"),
            user_id: row.get("user_id"),
            messages_count: row.get("messages_count"),
            last_message: row.get("last_message"),
            last_message_at: row
                .get::<Option<NaiveDateTime>, _>("last_message_at")
                .map(|d| d.to_string()),
            updated_at: row
                .get::<Option<NaiveDateTime>, _>("updated_at")
                .map(|d| d.to_string()),
        })
        .collect();

    Ok(Json(SessionListResponse {
        data,
        meta: SessionListMeta {
            current_page: page,
            last_page,
            per_page,
            total,
        },
    }))
}
