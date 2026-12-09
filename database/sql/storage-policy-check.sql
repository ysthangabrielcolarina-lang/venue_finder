-- Run this in the Supabase SQL Editor to show how the receipts bucket is protected.
-- It only reads. It changes nothing.

-- 1. The bucket must be private, with the limits that match the website's rules
--    (public = false, file_size_limit = 2097152 bytes = 2 MB, images only).
select id, name, public, file_size_limit, allowed_mime_types
from storage.buckets
where id = 'receipts';

-- 2. The storage policies. Supabase refuses every request that has no matching
--    RLS policy on storage.objects. We create NO policy for the receipts bucket, so
--    nobody can reach it through the Supabase web API. This query should return
--    no rows that mention 'receipts'.
select policyname, cmd, roles, qual
from pg_policies
where schemaname = 'storage'
  and tablename = 'objects'
  and (qual ilike '%receipts%' or with_check ilike '%receipts%');

-- 3. Who can open a receipt? Only the Laravel server, with its S3 access keys,
--    and only after ReservationPolicy allows it: the customer who made the
--    reservation, the owners of that venue, and admins.