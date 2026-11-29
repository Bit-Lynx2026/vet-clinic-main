# PawCare Veterinary Clinic

A starter Next.js website for the veterinary clinic, ready to deploy on Vercel and connect to Supabase.

## Run locally

1. Install Node.js 20.9 or newer.
2. Copy `.env.example` to `.env.local`.
3. Install dependencies and start the dev server:

```bash
npm install
npm run dev
```

Open http://localhost:3000.

## Supabase

The project is provisioned in Singapore. Environment values are provided in `.env.example`. The publishable key is safe for browser use; never add a Supabase service-role key to client-side code.

The database schema starter is in `supabase/migrations/202611290001_init.sql`. Apply it from the Supabase SQL Editor or using the Supabase CLI.

## Vercel

Import `Bit-Lynx2026/vet-clinic-main` into Vercel, set the two `NEXT_PUBLIC_SUPABASE_*` environment variables from `.env.example`, and deploy. Vercel access still needs to be authorized in ChatGPT to create/link the project directly.

## Customize before launch

- Replace the demo clinic name, email, and content with the clinic's real details.
- Add authentication and staff workflows before storing real client or pet records.
- Configure a custom domain and clinic privacy policy.
