terraform {
  required_version = ">= 1.6"

  required_providers {
    docker = {
      source  = "kreuzwerker/docker"
      version = "~> 3.0"
    }
  }
}

provider "docker" {
  # On Windows, uncomment this line if Terraform cannot find Docker:
  # host = "npipe:////./pipe/docker_engine"
}
