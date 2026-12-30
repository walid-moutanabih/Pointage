output "environment" {
  value = local.env
}

output "network" {
  value = docker_network.main.name
}

output "adminer_url" {
  value = "http://localhost:${var.adminer_ports[local.env]}"
}
