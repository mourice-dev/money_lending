import pg from 'pg';
import 'dotenv/config';

const { Pool } = pg;
export const pool = new Pool({
  connectionString: process.env.DATABASE_URL,
  ssl: process.env.NODE_ENV === 'production' ? { rejectUnauthorized: true } : { rejectUnauthorized: false },
  max: 8,
  idleTimeoutMillis: 15000,
  connectionTimeoutMillis: 30000,
  keepAlive: true,
  keepAliveInitialDelayMillis: 10000
});

pool.on('error', error => console.warn('An idle PostgreSQL connection was closed; the pool will replace it.', error.code || error.message));

function postgres(sql) {
  let index = 0;
  return sql.replace(/\?/g, () => `$${++index}`);
}

export async function query(sql, values = [], executor = pool) {
  let result;
  try {
    result = await executor.query(postgres(sql), values);
  } catch (error) {
    const retryableRead = executor === pool && /^\s*(SELECT|WITH)\b/i.test(sql);
    const transient = ['ECONNRESET','EPIPE','ETIMEDOUT','57P01','08000','08003','08006','08001','08004','08007'].includes(error.code)
      || /connection terminated|connection terminated unexpectedly|timeout expired/i.test(error.message || '');
    if (!retryableRead || !transient) throw error;
    await new Promise(resolve => setTimeout(resolve, 250));
    result = await executor.query(postgres(sql), values);
  }
  const rows = result.rows;
  rows.affectedRows = result.rowCount;
  rows.insertId = rows[0] ? Object.values(rows[0])[0] : undefined;
  return rows;
}

export async function withTransaction(callback) {
  const client = await pool.connect();
  try {
    await client.query('BEGIN');
    const result = await callback((sql, values = []) => query(sql, values, client));
    await client.query('COMMIT');
    return result;
  } catch (error) {
    await client.query('ROLLBACK');
    throw error;
  } finally {
    client.release();
  }
}
