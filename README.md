# Backend Service (Symfony)

Main API service for the application handling users and authentication.

# Requirements
1. Docksal (fin)
2. Docker

# Setup
1. Clone the project.
2. Create a .env file. Use .env.dist as a reference.
3. Clear ports if needed.
   Project uses Docksal's vhost-proxy, but exposes specific ports:
   postgres: 5437 (external access)
   web: 80 (server.docksal.site)
4. Initialize the project with Docksal and use: fin init

# Usage
- API is available at: http://server.docksal.site/api
- Database access: localhost:5437

# Commands
- Initial command: fin init
- Start: fin up
- Restart: fin reset

# JWT

The following steps needs to be done to generate JWT token:

`$ mkdir -p config/jwt`

`$ openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096`

`$ openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout`

Passphrase used to generate these .pem files are located in .env as JWT_PASSPHRASE key.

# PEM pass example
X3J3GbaXkdM4U4f9

