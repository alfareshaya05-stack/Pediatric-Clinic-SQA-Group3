# Existing synthetic demo deployments

Back up before applying this statement once to a schema missing the table.
New deployments initialize it in database.sql. Revert application code and
restore the snapshot to roll back. Use only synthetic messages. Reads return
at most one day of history. Writes clean up to 500 expired rows at a time.
An idle demo may retain expired rows on disk until another write.

~~~sql
CREATE TABLE chatbot_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_id CHAR(64) CHARACTER SET ascii NOT NULL,
    role ENUM('user','assistant') NOT NULL,
    message TEXT NOT NULL,
    tokens_used INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX conversation (session_id, id),
    INDEX expiry (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
~~~
