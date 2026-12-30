variable "environment" {
  description = "Name of the environment (dev, recette, prod)"
  type        = string
  default     = "dev"

  validation {
    condition     = contains(["dev", "recette", "prod"], var.environment)
    error_message = "The environment must be dev, recette or prod."
  }
}

variable "adminer_ports" {
  description = "Port of Adminer on this computer, for each environment"
  type        = map(number)
  default = {
    dev     = 8080
    recette = 8081
    prod    = 8082
  }
}

variable "db_password" {
  description = "Password of the MySQL user"
  type        = string
  sensitive   = true
}
