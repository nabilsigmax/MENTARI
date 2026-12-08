use chrono::NaiveDateTime;
use serde::{Deserialize, Serialize};

#[derive(Serialize, Deserialize, Clone)]
pub struct MessageResponse {
    pub id: i64,
    pub message: String,
    pub is_admin: bool,
    pub created_at: String,
}

pub fn format_hhmm(created_at: &NaiveDateTime) -> String {
    created_at.format("%H:%i").to_string()
}

#[derive(Serialize, Deserialize, Clone)]
pub struct EnsureChatSessionRequest {
    pub session_id: Option<String>,
    pub customer_name: Option<String>,
    pub user_id: Option<i64>,
}

#[derive(Serialize, Deserialize, Clone)]
pub struct ChatSessionResponse {
    pub session_id: String,
    pub messages: Vec<MessageResponse>,
}

#[derive(Serialize, Deserialize, Clone)]
pub struct CreateMessageRequest {
    pub message: String,
    pub is_admin: bool,
    pub user_id: Option<i64>,
}

#[derive(Serialize, Clone)]
pub struct SessionSummary {
    pub id: i64,
    pub customer_name: Option<String>,
    pub user_id: Option<i64>,
    pub messages_count: i64,
    pub last_message: Option<String>,
    pub last_message_at: Option<String>,
    pub updated_at: Option<String>,
}

#[derive(Serialize, Clone)]
pub struct SessionListMeta {
    pub current_page: i64,
    pub last_page: i64,
    pub per_page: i64,
    pub total: i64,
}

#[derive(Serialize, Clone)]
pub struct SessionListResponse {
    pub data: Vec<SessionSummary>,
    pub meta: SessionListMeta,
}
