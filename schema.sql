-- GameVault database schema — Supabase (Postgres) edition
-- Run this in your Supabase project: SQL Editor -> New query -> paste -> Run.

create table if not exists users (
    id bigint generated always as identity primary key,
    username varchar(32) not null unique,
    display_name varchar(64) not null,
    email varchar(190),
    avatar_url varchar(255),
    bio varchar(280) default '',
    provider varchar(20) not null,           -- 'discord' | 'google'
    provider_id varchar(64) not null,
    followers_count integer not null default 0,
    following_count integer not null default 0,
    verified_tier varchar(10) not null default 'none' check (verified_tier in ('none','verified','elite')),
    created_at timestamptz not null default now(),
    unique (provider, provider_id)
);

create table if not exists game_tags (
    id bigint generated always as identity primary key,
    name varchar(40) not null,
    slug varchar(40) not null unique
);

insert into game_tags (name, slug) values
    ('Roblox', 'roblox'),
    ('PUBG Mobile', 'pubg'),
    ('Free Fire', 'free_fire'),
    ('Minecraft', 'minecraft'),
    ('Other', 'other')
on conflict (slug) do update set name = excluded.name;

create table if not exists posts (
    id bigint generated always as identity primary key,
    user_id bigint not null references users(id) on delete cascade,
    caption varchar(500) default '',
    media_path varchar(500) default null,     -- now a full Supabase Storage public URL
    game_tag_id bigint references game_tags(id) on delete set null,
    likes_count integer not null default 0,
    comments_count integer not null default 0,
    created_at timestamptz not null default now()
);
create index if not exists idx_posts_created on posts (created_at desc);

create table if not exists likes (
    id bigint generated always as identity primary key,
    user_id bigint not null references users(id) on delete cascade,
    post_id bigint not null references posts(id) on delete cascade,
    created_at timestamptz not null default now(),
    unique (user_id, post_id)
);

create table if not exists follows (
    id bigint generated always as identity primary key,
    follower_id bigint not null references users(id) on delete cascade,
    following_id bigint not null references users(id) on delete cascade,
    created_at timestamptz not null default now(),
    unique (follower_id, following_id)
);

create table if not exists comments (
    id bigint generated always as identity primary key,
    post_id bigint not null references posts(id) on delete cascade,
    user_id bigint not null references users(id) on delete cascade,
    content varchar(500) not null,
    created_at timestamptz not null default now()
);

-- The PHP backend talks to Supabase with the service_role key, which bypasses
-- Row Level Security entirely. RLS is enabled below as a safety net only —
-- it stops the anon/public key (if it ever leaks or is used client-side)
-- from writing data, while still allowing public read access to the feed.
alter table users enable row level security;
alter table game_tags enable row level security;
alter table posts enable row level security;
alter table likes enable row level security;
alter table follows enable row level security;
alter table comments enable row level security;

create policy "public read" on users for select using (true);
create policy "public read" on game_tags for select using (true);
create policy "public read" on posts for select using (true);
create policy "public read" on likes for select using (true);
create policy "public read" on follows for select using (true);
create policy "public read" on comments for select using (true);
