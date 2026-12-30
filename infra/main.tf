locals {
  env    = var.environment
  prefix = "${local.env}-pointage"
}

# ---------- Network and storage
resource "docker_network" "main" {
  name = "${local.prefix}-net"
}

resource "docker_volume" "dbdata" {
  name = "${local.prefix}-dbdata"
}

# ---------- Database and administration
resource "docker_image" "mysql" {
  name         = "mysql:8.4"
  keep_locally = true
}

resource "docker_image" "adminer" {
  name         = "adminer:5"
  keep_locally = true
}

resource "docker_container" "db" {
  name    = "${local.prefix}-db"
  image   = docker_image.mysql.image_id
  restart = "unless-stopped"

  env = [
    "MYSQL_DATABASE=pointage_db",
    "MYSQL_USER=pointage",
    "MYSQL_PASSWORD=${var.db_password}",
    "MYSQL_RANDOM_ROOT_PASSWORD=yes",
  ]

  # Terraform waits until MySQL answers before it continues
  wait         = true
  wait_timeout = 180

  healthcheck {
    test     = ["CMD", "mysqladmin", "ping", "-h", "127.0.0.1"]
    interval = "5s"
    timeout  = "3s"
    retries  = 30
  }

  volumes {
    volume_name    = docker_volume.dbdata.name
    container_path = "/var/lib/mysql"
  }

  networks_advanced {
    name    = docker_network.main.name
    aliases = ["db"]
  }
}

resource "docker_container" "adminer" {
  name    = "${local.prefix}-adminer"
  image   = docker_image.adminer.image_id
  restart = "unless-stopped"

  ports {
    internal = 8080
    external = var.adminer_ports[local.env]
  }

  networks_advanced {
    name = docker_network.main.name
  }

  depends_on = [docker_container.db]
}
