use sqlx::MySqlPool;

pub async fn create_pool() -> MySqlPool {
    let database_url = std::env::var("DATABASE_URL")
        .unwrap_or_else(|_| "mysql://root:@127.0.0.1:3306/keripik_mentari".to_string());

    MySqlPool::connect(&database_url)
        .await
        .expect("Rust service gagal terhubung ke database")
}
