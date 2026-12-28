"""Run real, synthetic registration, booking and cancellation journeys on CI only."""
from datetime import date, timedelta
import json
from pathlib import Path
import secrets
from playwright.sync_api import sync_playwright, expect

site = 'http://127.0.0.1:8080/pediatric-clinic/'
results = []
folder = Path('coverage/screens')
folder.mkdir(parents=True, exist_ok=True)


def journey(browser, name, width, idx):
    case = {'engine': name, 'version': browser.version, 'width': width, 'passed': []}
    results.append(case)
    ctx = browser.new_context(viewport={'width': width, 'height': 900})
    ctx.route('**/*', lambda route: route.continue_() if route.request.url.startswith(site) else route.abort())
    page = ctx.new_page()
    page.set_default_timeout(8000)
    phase = 'registration'
    try:
        page.goto(site + 'auth/parent-register.php')
        password = secrets.token_hex(18)
        for field, value in [('full_name', 'Synthetic Browser'), ('email', f'ui{idx}@example.invalid'),
                             ('password', password), ('confirm_password', password)]:
            page.locator(f'input[name="{field}"]').fill(value)
        page.locator('button[type=submit]').click()
        page.wait_for_url('**/parent/dashboard.php')
        expect(page.locator('body')).to_contain_text('Dashboard')
        case['passed'].append(phase)
        phase = 'child'
        page.goto(site + 'parent/children.php')
        page.locator('button[onclick*="resetForm"]').last.click()
        page.locator('#f-name').fill('Synthetic Browser Child')
        page.locator('#f-dob').fill('2022-05-12')
        page.locator('#f-gender').select_option('other')
        page.locator('#child-modal button[type=submit]').click()
        expect(page.locator('body')).to_contain_text('Synthetic Browser Child')
        phase = 'booking'
        page.goto(site + 'parent/book-appointment.php')
        page.locator('#child-select').select_option(index=1)
        page.locator('#dept-card-1').click()
        page.locator('#next-1').click()
        page.locator('#doctor-select').select_option('1')
        page.locator('button[onclick="goStep(3)"]:visible').click()
        day = date.today() + timedelta(days=(idx + 1) * 7 - date.today().weekday())
        page.locator('#appt-date').fill(day.isoformat())
        page.locator('#appt-date').press('Tab')
        page.locator('.slot-btn:not(.unavailable)').first.click()
        page.locator('button[onclick="goStep(4)"]:visible').click()
        page.locator('[name=reason_for_visit]').fill('Synthetic compatibility check')
        page.locator('#submit-btn').click()
        expect(page.locator('body')).to_contain_text('Appointment booked successfully')
        case['passed'].append(phase)
        phase = 'cancellation'
        page.once('dialog', lambda dialog: dialog.accept())
        page.locator('form:has(input[name=cancel_id]) button[type=submit]').click()
        expect(page.locator('body')).to_contain_text('Appointment cancelled successfully')
        expect(page.locator('[name=cancel_id]')).to_have_count(0)
        case['passed'].append(phase)
        page.screenshot(path=str(folder / f'{name}-{width}.png'))
    except Exception as error:
        # Never print form contents, supplied values, cookies or raw traces.
        case['failure'] = [phase, type(error).__name__, error.__traceback__.tb_lineno]
    finally:
        ctx.close()
        Path('coverage/compatibility.json').write_text(json.dumps(results, indent=2))
        print(case)


with sync_playwright() as pw:
    for engine in ['chromium', 'firefox']:
        session = getattr(pw, engine).launch(headless=True)
        for viewport in [390, 1366]:
            journey(session, engine, viewport, len(results))
        session.close()
if len(results) != 4 or any(len(c['passed']) != 3 or 'failure' in c for c in results):
    raise SystemExit('Incomplete browser matrix')
