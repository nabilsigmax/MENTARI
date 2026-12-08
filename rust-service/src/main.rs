mod chat;
mod db;
mod midtrans;
mod models;

use axum::routing::{delete, get, post};
use axum::Router;

#[derive(Clone)]
pub struct AppState {
    pub db: sqlx::MySqlPool,
}

#[tokio::main]
async fn main() {
    let db = db::create_pool().await;
    let state = AppState { db };

    let app = Router::new()
        .route("/internal/chat/sessions/ensure", post(chat::ensure_session))
        .route(
            "/internal/chat/sessions",
            get(chat::list_sessions).delete(chat::delete_session),
        )
        .route(
            "/internal/chat/sessions/{session_id}/messages",
            get(chat::list_messages).post(chat::create_message),
        )
        .route(
            "/internal/chat/sessions/{session_id}",
            delete(chat::delete_session),
        )
        .route(
            "/internal/midtrans/transactions",
            post(midtrans::create_transaction),
        )
        .route(
            "/internal/midtrans/transactions/{order_id}/status",
            get(midtrans::transaction_status),
        )
        .route("/internal/midtrans/notifications", post(midtrans::webhook))
        .with_state(state);

    let listener = tokio::net::TcpListener::bind("0.0.0.0:8080")
        .await
        .expect("gagal bind port Rust service");
    axum::serve(listener, app)
        .await
        .expect("Rust service gagal berjalan");
}
