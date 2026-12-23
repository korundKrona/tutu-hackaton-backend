<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Update events (imageUrl, suggestedOrigin) and carrier_services (minPassengers, estimatedPrice, decisionBy) for 2026-12-24 spec';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE events DROP COLUMN cover, ADD image_url VARCHAR(255) NOT NULL, ADD suggested_origin VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE carrier_services ADD min_passengers INT NOT NULL, ADD estimated_price INT DEFAULT NULL, ADD decision_by VARCHAR(16) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE events ADD cover INT NOT NULL DEFAULT 0, DROP COLUMN image_url, DROP COLUMN suggested_origin');
        $this->addSql('ALTER TABLE carrier_services DROP COLUMN min_passengers, DROP COLUMN estimated_price, DROP COLUMN decision_by');
    }
}
