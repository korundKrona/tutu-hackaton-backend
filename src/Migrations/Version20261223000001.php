<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create Events catalog, transfer requests, carrier services, and bookings tables';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE events (id VARCHAR(64) NOT NULL, title VARCHAR(255) NOT NULL, category VARCHAR(32) NOT NULL, city VARCHAR(100) NOT NULL, venue VARCHAR(255) NOT NULL, event_date VARCHAR(10) NOT NULL, time VARCHAR(5) NOT NULL, end_time VARCHAR(5) NOT NULL, price INT NOT NULL, old_price INT DEFAULT NULL, cover INT NOT NULL, sport VARCHAR(100) DEFAULT NULL, sort_order INT NOT NULL, INDEX idx_events_date_time (event_date, time), INDEX idx_events_sort_order (sort_order), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE fares (id INT AUTO_INCREMENT NOT NULL, origin VARCHAR(100) NOT NULL, destination VARCHAR(100) NOT NULL, price INT NOT NULL, UNIQUE INDEX uniq_fares_origin_dest (origin, destination), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE city_routes (city VARCHAR(100) NOT NULL, mode VARCHAR(32) NOT NULL, terminal VARCHAR(255) NOT NULL, duration INT NOT NULL, offset_minutes INT NOT NULL, transfer INT NOT NULL, boarding INT NOT NULL, departures JSON NOT NULL, returns JSON NOT NULL, hotels JSON NOT NULL, PRIMARY KEY (city)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE airport_connections (origin VARCHAR(100) NOT NULL, duration INT NOT NULL, PRIMARY KEY (origin)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE nevyansk_bus_durations (destination VARCHAR(100) NOT NULL, duration INT NOT NULL, PRIMARY KEY (destination)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE venue_transfers (event_id VARCHAR(64) NOT NULL, duration INT NOT NULL, PRIMARY KEY (event_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE transfer_stops (id INT AUTO_INCREMENT NOT NULL, event_id VARCHAR(64) NOT NULL, city VARCHAR(100) NOT NULL, duration INT NOT NULL, initial_passengers INT NOT NULL, sort_order INT NOT NULL, UNIQUE INDEX uniq_transfer_stops_event_city (event_id, city), INDEX idx_transfer_stops_event_order (event_id, sort_order), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE transfer_requests (id INT AUTO_INCREMENT NOT NULL, session_id VARCHAR(36) NOT NULL, event_id VARCHAR(64) NOT NULL, event_date VARCHAR(10) NOT NULL, city VARCHAR(100) NOT NULL, people INT NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX uniq_transfer_req_session_event_date (session_id, event_id, event_date), INDEX idx_transfer_req_event_date (event_id, event_date), INDEX idx_transfer_req_session (session_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE carrier_services (id INT AUTO_INCREMENT NOT NULL, event_id VARCHAR(64) NOT NULL, event_date VARCHAR(10) NOT NULL, status VARCHAR(20) NOT NULL, price INT DEFAULT NULL, delay INT NOT NULL, UNIQUE INDEX uniq_carrier_service_event_date (event_id, event_date), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE bookings (id INT AUTO_INCREMENT NOT NULL, booking_id VARCHAR(64) NOT NULL, session_id VARCHAR(36) NOT NULL, event_id VARCHAR(64) NOT NULL, event_snapshot JSON NOT NULL, plan_snapshot JSON NOT NULL, budget INT DEFAULT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_bookings_booking_id (booking_id), INDEX idx_bookings_session (session_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE bookings');
        $this->addSql('DROP TABLE carrier_services');
        $this->addSql('DROP TABLE transfer_requests');
        $this->addSql('DROP TABLE transfer_stops');
        $this->addSql('DROP TABLE venue_transfers');
        $this->addSql('DROP TABLE nevyansk_bus_durations');
        $this->addSql('DROP TABLE airport_connections');
        $this->addSql('DROP TABLE city_routes');
        $this->addSql('DROP TABLE fares');
        $this->addSql('DROP TABLE events');
    }
}
