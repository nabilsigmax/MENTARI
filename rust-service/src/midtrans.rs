use axum::extract::{Path, State};
use axum::http::StatusCode;
use axum::Json;
use serde::Deserialize;
use sha2::{Digest, Sha512};
use sqlx::Row;

use crate::AppState;

pub type MidtransError = (StatusCode, Json<serde_json::Value>);

#[derive(Deserialize)]
pub struct CreateTransactionRequest {
    pub transaction_details: TransactionDetails,
    pub item_details: Option<Vec<ItemDetail>>,
    pub customer_details: Option<CustomerDetails>,
    pub enabled_payments: Option<Vec<String>>,
}

#[derive(Deserialize, Clone)]
pub struct TransactionDetails {
    pub order_id: String,
    pub gross_amount: i64,
}

#[derive(Deserialize, Clone)]
pub struct ItemDetail {
    pub id: Option<String>,
    pub price: Option<i64>,
    pub quantity: Option<i64>,
    pub name: Option<String>,
}

#[derive(Deserialize, Clone)]
pub struct CustomerDetails {
    pub first_name: Option<String>,
    pub phone: Option<String>,
}

#[derive(Deserialize)]
pub struct MidtransWebhookRequest {
    pub order_id: String,
    pub status_code: String,
    pub gross_amount: serde_json::Value,
    pub signature_key: String,
    pub transaction_status: String,
    pub payment_type: String,
}

fn midtrans_error(status: StatusCode, message: String) -> MidtransError {
    (status, Json(serde_json::json!({ "message": message })))
}

fn midtrans_base_url() -> String {
    std::env::var("MIDTRANS_BASE_URL")
        .unwrap_or_else(|_| "https://api.sandbox.midtrans.com".to_string())
}

fn midtrans_server_key() -> String {
    std::env::var("MIDTRANS_SERVER_KEY").unwrap_or_default()
}

fn midtrans_client() -> reqwest::Client {
    reqwest::Client::builder()
        .timeout(std::time::Duration::from_secs(10))
        .build()
        .expect("gagal membuat reqwest client")
}

pub async fn create_transaction(
    State(_state): State<AppState>,
    Json(body): Json<CreateTransactionRequest>,
) -> Result<Json<serde_json::Value>, MidtransError> {
    let server_key = midtrans_server_key();
    if server_key.is_empty() {
        return Err(midtrans_error(
            StatusCode::BAD_REQUEST,
            "Midtrans server key belum dikonfigurasi".to_string(),
        ));
    }

    let mut payload = serde_json::json!({
        "transaction_details": {
            "order_id": body.transaction_details.order_id,
            "gross_amount": body.transaction_details.gross_amount,
        },
    });

    if let Some(item_details) = &body.item_details {
        let items: Vec<serde_json::Value> = item_details
            .iter()
            .map(|i| {
                serde_json::json!({
                    "id": i.id,
                    "price": i.price,
                    "quantity": i.quantity,
                    "name": i.name,
                })
            })
            .collect();
        payload["item_details"] = serde_json::json!(items);
    }

    if let Some(customer_details) = &body.customer_details {
        payload["customer_details"] = serde_json::json!({
            "first_name": customer_details.first_name,
            "phone": customer_details.phone,
        });
    }

    if let Some(enabled_payments) = &body.enabled_payments {
        payload["enabled_payments"] = serde_json::json!(enabled_payments);
    }

    let response = midtrans_client()
        .post(format!("{}/v2/transactions", midtrans_base_url()))
        .basic_auth(&server_key, Some(""))
        .json(&payload)
        .send()
        .await
        .map_err(|e| {
            midtrans_error(
                StatusCode::BAD_GATEWAY,
                format!("Midtrans request gagal: {}", e),
            )
        })?;

    let status = response.status();
    let body_text = response.text().await.map_err(|e| {
        midtrans_error(
            StatusCode::BAD_GATEWAY,
            format!("Midtrans response gagal: {}", e),
        )
    })?;

    if !status.is_success() {
        return Err(midtrans_error(
            StatusCode::BAD_GATEWAY,
            format!("Midtrans gagal membuat transaksi: {}", body_text),
        ));
    }

    let transaction: serde_json::Value = serde_json::from_str(&body_text).map_err(|e| {
        midtrans_error(
            StatusCode::BAD_GATEWAY,
            format!("Midtrans response JSON gagal: {}", e),
        )
    })?;

    Ok(Json(transaction))
}

pub async fn transaction_status(
    State(_state): State<AppState>,
    Path(order_id): Path<String>,
) -> Result<Json<serde_json::Value>, MidtransError> {
    let server_key = midtrans_server_key();
    if server_key.is_empty() {
        return Err(midtrans_error(
            StatusCode::BAD_REQUEST,
            "Midtrans server key belum dikonfigurasi".to_string(),
        ));
    }

    let response = midtrans_client()
        .get(format!("{}/v2/{}/status", midtrans_base_url(), order_id))
        .basic_auth(&server_key, Some(""))
        .send()
        .await
        .map_err(|e| {
            midtrans_error(
                StatusCode::BAD_GATEWAY,
                format!("Midtrans request gagal: {}", e),
            )
        })?;

    let status = response.status();
    let body_text = response.text().await.map_err(|e| {
        midtrans_error(
            StatusCode::BAD_GATEWAY,
            format!("Midtrans response gagal: {}", e),
        )
    })?;

    if !status.is_success() {
        return Err(midtrans_error(
            StatusCode::BAD_GATEWAY,
            format!("Midtrans gagal memeriksa status transaksi: {}", body_text),
        ));
    }

    let transaction: serde_json::Value = serde_json::from_str(&body_text).map_err(|e| {
        midtrans_error(
            StatusCode::BAD_GATEWAY,
            format!("Midtrans response JSON gagal: {}", e),
        )
    })?;

    Ok(Json(transaction))
}

pub async fn webhook(
    State(state): State<AppState>,
    Json(body): Json<MidtransWebhookRequest>,
) -> Result<Json<serde_json::Value>, MidtransError> {
    let server_key = midtrans_server_key();
    if server_key.is_empty() {
        return Err(midtrans_error(
            StatusCode::BAD_REQUEST,
            "Midtrans server key belum dikonfigurasi".to_string(),
        ));
    }

    let gross_amount = body
        .gross_amount
        .as_str()
        .map(|s| s.to_string())
        .unwrap_or_else(|| body.gross_amount.to_string());

    let mut hasher = Sha512::new();
    hasher.update(format!(
        "{}{}{}{}",
        body.order_id, body.status_code, gross_amount, server_key
    ));
    let digest = hasher.finalize();
    let expected_signature = hex::encode(digest);

    if !expected_signature.eq_ignore_ascii_case(body.signature_key.trim()) {
        return Err(midtrans_error(
            StatusCode::FORBIDDEN,
            "Invalid signature".to_string(),
        ));
    }

    let orders = sqlx::query(
        "SELECT p.id, p.status, p.jumlah, p.metode_pembayaran, p.transaction_status, p.payment_type, p.user_id, p.keripik_id, k.stok AS stok
         FROM pesanans p
         LEFT JOIN keripiks k ON k.id = p.keripik_id
         WHERE p.midtrans_order_id = ?",
    )
    .bind(&body.order_id)
    .fetch_all(&state.db)
    .await
    .map_err(|e| midtrans_error(StatusCode::INTERNAL_SERVER_ERROR, format!("Database error: {}", e)))?;

    if orders.is_empty() {
        return Err(midtrans_error(
            StatusCode::NOT_FOUND,
            "Order not found".to_string(),
        ));
    }

    let capture_or_settlement =
        body.transaction_status == "capture" || body.transaction_status == "settlement";

    for row in orders {
        let pesanan_status: String = row.get("status");
        let was_paid = pesanan_status == "dibayar";
        let is_terminal = pesanan_status == "dikirim" || pesanan_status == "selesai";

        let new_status: Option<String> = if capture_or_settlement {
            if !is_terminal {
                Some("dibayar".to_string())
            } else {
                None
            }
        } else if body.transaction_status == "pending" {
            if !["dibayar", "diproses", "dikirim", "selesai"].contains(&pesanan_status.as_str()) {
                Some("pending".to_string())
            } else {
                None
            }
        } else if ["deny", "cancel", "expire"].contains(&body.transaction_status.as_str()) {
            if !is_terminal {
                Some("batal".to_string())
            } else {
                None
            }
        } else {
            None
        };

        if let Some(new_status) = new_status {
            sqlx::query(
                "UPDATE pesanans SET status = ?, transaction_status = ?, payment_type = ? WHERE id = ?",
            )
            .bind(&new_status)
            .bind(&body.transaction_status)
            .bind(&body.payment_type)
            .bind(row.get::<i64, _>("id"))
            .execute(&state.db)
            .await
            .map_err(|e| midtrans_error(StatusCode::INTERNAL_SERVER_ERROR, format!("Database error: {}", e)))?;

            if capture_or_settlement && !was_paid && !is_terminal {
                let stok: Option<i64> = row.get("stok");
                if stok.is_some() {
                    sqlx::query("UPDATE keripiks SET stok = GREATEST(stok - ?, 0) WHERE id = ?")
                        .bind(row.get::<i64, _>("jumlah"))
                        .bind(row.get::<i64, _>("keripik_id"))
                        .execute(&state.db)
                        .await
                        .map_err(|e| {
                            midtrans_error(
                                StatusCode::INTERNAL_SERVER_ERROR,
                                format!("Database error: {}", e),
                            )
                        })?;
                }
            }
        }
    }

    Ok(Json(serde_json::json!({ "message": "OK" })))
}
