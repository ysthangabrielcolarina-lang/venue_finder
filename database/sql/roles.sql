-- Nobody gets to create tables in the public schema except the administrator.
REVOKE CREATE ON SCHEMA public FROM PUBLIC;

-- Let both roles connect and see the schema.
-- current_database() makes this work on every environment, whatever the database is
-- called (venue_finder locally, venue_finder_staging, or "postgres" on a hosted server).
DO $$
BEGIN
  EXECUTE format('GRANT CONNECT ON DATABASE %I TO venue_app, venue_readonly', current_database());
END
$$;
GRANT USAGE ON SCHEMA public TO venue_app, venue_readonly;

-- venue_app: what the website needs, nothing more.
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO venue_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO venue_app;

-- Tables created later by the administrator get the same permissions automatically.
ALTER DEFAULT PRIVILEGES IN SCHEMA public
  GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO venue_app;
ALTER DEFAULT PRIVILEGES IN SCHEMA public
  GRANT USAGE, SELECT ON SEQUENCES TO venue_app;

-- venue_readonly: public information only. No users, no reservations.
GRANT SELECT ON venues, amenities, amenity_venue, barangays TO venue_readonly;