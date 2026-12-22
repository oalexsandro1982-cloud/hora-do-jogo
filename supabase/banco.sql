-- Hora do Jogo: banco de dados no Supabase
-- Cole tudo isto em SQL Editor > New query e clique em Run.

-- 1. Um perfil por cliente: situação da assinatura e progresso salvo
create table if not exists public.perfis (
  id uuid primary key references auth.users(id) on delete cascade,
  email text,
  nome text,
  criado_em timestamptz not null default now(),
  visto_em timestamptz,
  situacao text not null default 'gratis' check (situacao in ('gratis','assinante','bloqueado')),
  pago_ate timestamptz,
  admin boolean not null default false,
  progresso jsonb,
  salvo_em timestamptz
);

-- 2. Configurações do jogo, que você muda pelo painel
create table if not exists public.config (
  id int primary key default 1 check (id = 1),
  preco numeric(6,2) not null default 4.90,
  fases_gratis int not null default 12
);
insert into public.config (id) values (1) on conflict do nothing;

-- 3. Cria o perfil sozinho quando alguém entra pela primeira vez
create or replace function public.novo_perfil() returns trigger
language plpgsql security definer set search_path = public as $$
begin
  insert into public.perfis (id, email, nome)
  values (new.id, new.email, coalesce(new.raw_user_meta_data->>'full_name', new.raw_user_meta_data->>'name'))
  on conflict (id) do nothing;
  return new;
end $$;
drop trigger if exists ao_criar_usuario on auth.users;
create trigger ao_criar_usuario after insert on auth.users
  for each row execute function public.novo_perfil();

-- 4. Quem é administrador
create or replace function public.e_admin() returns boolean
language sql stable security definer set search_path = public as $$
  select coalesce((select admin from public.perfis where id = auth.uid()), false)
$$;

-- 5. Segurança: cada cliente só vê e salva o próprio progresso;
--    só o administrador vê todos e muda assinatura e bloqueio
alter table public.perfis enable row level security;
alter table public.config enable row level security;

drop policy if exists "ver o proprio perfil" on public.perfis;
create policy "ver o proprio perfil" on public.perfis for select using (id = auth.uid() or public.e_admin());
drop policy if exists "salvar o proprio progresso" on public.perfis;
create policy "salvar o proprio progresso" on public.perfis for update using (id = auth.uid() or public.e_admin());

revoke update on public.perfis from authenticated;
grant update (progresso, salvo_em, visto_em, nome) on public.perfis to authenticated;

-- o administrador muda situação e validade por esta função
create or replace function public.admin_mudar(cliente uuid, nova_situacao text, ate timestamptz)
returns void language plpgsql security definer set search_path = public as $$
begin
  if not public.e_admin() then raise exception 'Somente administrador'; end if;
  update public.perfis set situacao = nova_situacao, pago_ate = ate where id = cliente;
end $$;

drop policy if exists "ler config" on public.config;
create policy "ler config" on public.config for select using (true);
drop policy if exists "admin muda config" on public.config;
create policy "admin muda config" on public.config for update using (public.e_admin());

-- 6. Depois do seu primeiro login no jogo, rode esta linha com o seu e-mail para virar administrador:
-- update public.perfis set admin = true where email = 'SEU-EMAIL@gmail.com';
