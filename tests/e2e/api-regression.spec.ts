import { test, expect, request } from '@playwright/test';

const base = process.env.BASE_URL;
const staffUser = process.env.E2E_STAFF_USERNAME;
const staffPass = process.env.E2E_STAFF_PASSWORD;
const ownerUser = process.env.E2E_OWNER_USERNAME;
const ownerPass = process.env.E2E_OWNER_PASSWORD;
const ownerPetId = process.env.E2E_OWNER_PET_ID;
const otherPetId = process.env.E2E_OTHER_OWNER_PET_ID;
const slotDate = process.env.E2E_BOOKING_DATE;
const slotTime = process.env.E2E_BOOKING_TIME;

test.beforeAll(() => {
  if (!base || !staffUser || !staffPass || !ownerUser || !ownerPass) throw new Error('Set BASE_URL and staging staff/owner credentials.');
  const url = new URL(base);
  if (url.hostname === 'vet-clinic-main.vercel.app' || url.hostname.endsWith('.vercel.app') && process.env.E2E_ALLOW_VERCEL_PREVIEW !== '1') {
    throw new Error('E2E must target isolated staging. Vercel URLs require explicit E2E_ALLOW_VERCEL_PREVIEW=1.');
  }
  if (!url.hostname.includes('staging') && process.env.E2E_STAGING_CONFIRM !== 'I_CONFIRM_STAGING') throw new Error('Set E2E_STAGING_CONFIRM=I_CONFIRM_STAGING after verifying the staging database.');
});

async function login(ctx, username, password) {
  const response = await ctx.post('/api/auth.php?action=login', { data: { username, password } });
  expect(response.ok()).toBeTruthy();
  expect((await response.json()).success).toBeTruthy();
}
test('invalid credentials rejected; valid owner session survives reload and logout', async ({ playwright }) => {
  const ctx=await playwright.request.newContext({baseURL:base});
  const bad=await ctx.post('/api/auth.php?action=login',{data:{username:ownerUser,password:'wrong-test-password'}});
  expect(bad.status()).toBeGreaterThanOrEqual(400);
  await login(ctx,ownerUser,ownerPass);
  expect((await (await ctx.get('/api/auth.php?action=me')).json()).success).toBeTruthy();
  await ctx.get('/');
  expect((await (await ctx.get('/api/auth.php?action=me')).json()).success).toBeTruthy();
  await ctx.post('/api/auth.php?action=logout');
  expect((await (await ctx.get('/api/auth.php?action=me')).json()).success).toBeFalsy();
  await ctx.dispose();
});
test('owner is denied staff APIs and cannot access another owner pet', async ({ playwright }) => {
  const ctx=await playwright.request.newContext({baseURL:base}); await login(ctx,ownerUser,ownerPass);
  expect((await ctx.get('/api/users.php')).status()).toBe(403);
  expect((await ctx.get('/api/records.php?resource=pets')).status()).toBe(403);
  if(otherPetId){const r=await ctx.post('/api/owner.php?action=request_appointment',{data:{pet_id:otherPetId,appointment_date:slotDate,appointment_time:slotTime,purpose:'staging IDOR test'}});expect([403,422]).toContain(r.status());}
  await ctx.dispose();
});
test('staff list pagination is bounded and returns metadata', async ({ playwright }) => {
  const ctx=await playwright.request.newContext({baseURL:base});await login(ctx,staffUser,staffPass);
  const r=await ctx.get('/api/appointments.php?action=list&page=1&limit=5&sort=date&direction=desc');
  expect(r.ok()).toBeTruthy();const body=await r.json();expect(body.pagination.page).toBe(1);expect(body.pagination.limit).toBe(5);expect(body.appointments.length).toBeLessThanOrEqual(5);
  const capped=await ctx.get('/api/appointments.php?action=list&page=1&limit=500');expect((await capped.json()).pagination.limit).toBe(100);
  await ctx.dispose();
});
test('owner booking validation and slot conflict responses', async ({ playwright }) => {
  test.skip(!ownerPetId||!slotDate||!slotTime,'Configure staging pet and booking slot environment variables.');
  const ctx=await playwright.request.newContext({baseURL:base});await login(ctx,ownerUser,ownerPass);
  const invalid=await ctx.post('/api/owner.php?action=request_appointment',{data:{pet_id:ownerPetId,purpose:'missing date/time'}});
  expect(invalid.status()).toBe(422);
  const payload={pet_id:ownerPetId,appointment_date:slotDate,appointment_time:slotTime,purpose:'Playwright staging appointment'};
  const first=await ctx.post('/api/owner.php?action=request_appointment',{data:payload});
  const second=await ctx.post('/api/owner.php?action=request_appointment',{data:payload});
  expect([201,409,422]).toContain(first.status());expect([409,422]).toContain(second.status());
  await ctx.dispose();
});
