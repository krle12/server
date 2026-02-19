<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20250702072743_CreateUsersTable extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql("
            CREATE TABLE users (
                id UUID DEFAULT uuid_generate_v4() NOT NULL,
                email VARCHAR(180) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                roles JSONB DEFAULT '[]',
                PRIMARY KEY(id)
            )
        ");

        $this->addSql("CREATE INDEX email_idx ON users(email)");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DROP TABLE users");
    }
}
