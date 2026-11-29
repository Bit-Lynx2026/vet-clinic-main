-- Starter schema for a veterinary clinic.
-- This schema is intentionally protected by RLS. Add authenticated staff workflows
-- and policies after configuring Supabase Auth and roles.

create extension if not exists pgcrypto;

create table if not exists public.pet_owners (
  id uuid primary key references auth.users(id) on delete cascade,
  full_name text not null,
  phone text,
  email text,
  created_at timestamptz not null default now()
);

create table if not exists public.pets (
  id uuid primary key default gen_random_uuid(),
  owner_id uuid not null references public.pet_owners(id) on delete cascade,
  name text not null,
  species text not null check (species in ('dog','cat','bird','rabbit','other')),
  breed text,
  date_of_birth date,
  notes text,
  created_at timestamptz not null default now()
);

create table if not exists public.appointments (
  id uuid primary key default gen_random_uuid(),
  owner_id uuid not null references public.pet_owners(id) on delete cascade,
  pet_id uuid not null references public.pets(id) on delete cascade,
  scheduled_at timestamptz not null,
  reason text not null,
  status text not null default 'requested'
    check (status in ('requested','confirmed','completed','cancelled')),
  created_at timestamptz not null default now()
);

alter table public.pet_owners enable row level security;
alter table public.pets enable row level security;
alter table public.appointments enable row level security;

-- Owners can only access their own profile and linked records.
create policy "Owners read own profile" on public.pet_owners
  for select to authenticated using (id = (select auth.uid()));
create policy "Owners create own profile" on public.pet_owners
  for insert to authenticated with check (id = (select auth.uid()));
create policy "Owners update own profile" on public.pet_owners
  for update to authenticated using (id = (select auth.uid()))
  with check (id = (select auth.uid()));

create policy "Owners manage own pets" on public.pets
  for all to authenticated using (owner_id = (select auth.uid()))
  with check (owner_id = (select auth.uid()));

create policy "Owners manage own appointments" on public.appointments
  for all to authenticated using (owner_id = (select auth.uid()))
  with check (
    owner_id = (select auth.uid())
    and exists (
      select 1 from public.pets
      where pets.id = appointments.pet_id
        and pets.owner_id = (select auth.uid())
    )
  );

create index if not exists pets_owner_id_idx on public.pets(owner_id);
create index if not exists appointments_owner_id_idx on public.appointments(owner_id);
create index if not exists appointments_scheduled_at_idx on public.appointments(scheduled_at);
