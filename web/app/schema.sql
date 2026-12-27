-- Esquema para MySQL 5.7+ / MariaDB 10.3+. Lo ejecuta install.php, que cambia cada {nombre}
-- por ese nombre con el prefijo elegido. Las claves ajenas también lo llevan: sus nombres
-- no pueden repetirse dentro de una misma base de datos.
-- Todas las fechas se guardan en UTC.

CREATE TABLE {users} (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  google_sub      VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  email           VARCHAR(320) NOT NULL DEFAULT '',
  username        VARCHAR(30) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  display_name    VARCHAR(80) NULL,
  tag_filter_mode ENUM('path', 'single') NOT NULL DEFAULT 'path',
  created_at      DATETIME(3) NOT NULL,
  UNIQUE KEY users_google_sub (google_sub),
  UNIQUE KEY users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sesiones propias: las de PHP caducan a los pocos minutos en muchos hostings compartidos.
-- Solo se guarda el hash del identificador que lleva la cookie.
CREATE TABLE {sessions} (
  token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  user_id    BIGINT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL,
  KEY sessions_user (user_id),
  KEY sessions_expires (expires_at),
  CONSTRAINT {sessions_user_fk} FOREIGN KEY (user_id) REFERENCES {users} (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Entradas con Google a medio hacer.
CREATE TABLE {login_attempts} (
  state_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  nonce      VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  verifier   VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  next_path  TEXT NOT NULL,
  expires_at DATETIME NOT NULL,
  KEY login_attempts_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE {bookmarks} (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id        BIGINT UNSIGNED NOT NULL,
  url            VARCHAR(2048) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  -- Huella de la dirección (url_hash en lib.php): la misma para sus variantes.
  url_hash       CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  title          VARCHAR(300) NOT NULL,
  description    TEXT NOT NULL,
  is_public      TINYINT(1) NOT NULL DEFAULT 0,
  -- Lista JSON de etiquetas propuestas; NULL si aún no se han pedido.
  suggested_tags TEXT NULL,
  created_at     DATETIME(3) NOT NULL,
  updated_at     DATETIME(3) NOT NULL,
  KEY bookmarks_user_created (user_id, created_at, id),
  KEY bookmarks_url (url_hash, is_public, user_id),
  CONSTRAINT {bookmarks_user_fk} FOREIGN KEY (user_id) REFERENCES {users} (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE {bookmark_tags} (
  bookmark_id BIGINT UNSIGNED NOT NULL,
  tag         VARCHAR(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  position    TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (bookmark_id, tag),
  KEY bookmark_tags_tag (tag),
  CONSTRAINT {bookmark_tags_fk} FOREIGN KEY (bookmark_id) REFERENCES {bookmarks} (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
