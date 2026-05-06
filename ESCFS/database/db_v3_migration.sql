-- ESCFS V3.0 Database Migration
-- Run this once to upgrade an existing ESCFS database.
-- Safe to run multiple times (uses IF NOT EXISTS / IGNORE).

-- Add stream_port column to workstations (stores agent Flask port)
ALTER TABLE workstations 
    ADD COLUMN IF NOT EXISTS stream_port INT DEFAULT 5555 AFTER disk_info;

-- Add cpu_usage and ram_usage for live monitoring
ALTER TABLE workstations
    ADD COLUMN IF NOT EXISTS cpu_usage FLOAT DEFAULT 0 AFTER stream_port,
    ADD COLUMN IF NOT EXISTS ram_usage FLOAT DEFAULT 0 AFTER cpu_usage;

-- Ensure blocked_items has a category column for UI grouping
ALTER TABLE blocked_items
    ADD COLUMN IF NOT EXISTS category VARCHAR(50) DEFAULT 'General' AFTER reason;
