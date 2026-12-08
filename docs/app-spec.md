# To Do: App Specification

The agreed plan for the "To Do" app. Build it step by step (see "Build Steps" at the end).

---

## 1. Main Flow

```
USER → CREATE TASK → REMINDING → MARK DONE
```

## 2. Task Types

| Type            | What it is      | Special part                                              |
|-----------------|-----------------|-----------------------------------------------------------|
| **TO DO LIST**  | Something to do | Items are optional. A "verb" trigger is optional, e.g. "when I open Claude on my phone". |
| **BLANK SHEET** | A free note     | To read later.                                            |

(TO DO LIST took the place of the old MENU and HAVE TO DO types. Old tasks of both types became TO DO LIST.)

**TO DO LIST rules**
- Each item can be marked done by itself.
- When **all** items are ticked, the list becomes done by itself.
- The whole list can be marked done by a click, even if some items are not done.
- Unticking an item opens the list again.

## 3. Task Settings

Every task has 4 settings. Each type has **default values**. The user can change them when creating or editing the task.

### 3.1 Deleting

Each task has **one** delete rule.

| Type        | Rule options                                              |
|-------------|-----------------------------------------------------------|
| TO DO LIST  | After done · After N reminders · Timer                    |
| BLANK SHEET | Once read · After N readings                              |

- **Timer** can be **after a period** (e.g. 7 days after creation) or **on a date**.
- **Read** = the user opens the task page.
- Every type can also choose **Never** (keep the task).
- Deleted tasks (by hand or by a rule) go to a **Trash** for 7 days, then they are removed for good.
- Restoring a task that its own rule deleted turns its auto delete to **Never**, so it does not go straight back to the trash.
- Opening the edit page or the list is **not** a reading. Only opening the task page is.

### 3.2 Sharing

Send the task to another person **so that this person reminds me**.
The person does not need an account. The message goes by their sharing way.

- **Ways:** WhatsApp, SMS, Email.
- **Priority** has 2 parts:
  1. **Way order**, e.g. WhatsApp → Email → SMS.
  2. **Person order**, e.g. person 99 → then person 88.
- **Automatic help (help chain):** person 1 by way 1, way 2, way 3, then person 2 … (up to 3 people and 3 ways).
  If nobody **answers** within the wait time (default **10 minutes**), the app sends the next one by itself.
- **Answered** = the contact pressed **"OK, I'll remind them"** on the link page (Gmail cannot tell us if an email was read or answered).
  The chain also stops when the task is done, is in the trash, or the user presses Stop. The user is told when someone answers, or when nobody did.
- Ways a person has no address for are left out. WhatsApp/SMS are **skipped** until Twilio keys are in `.env`; a sending error also skips to the next step.
- **Contacts** have a name, an email and/or a phone (an 8-digit number is taken as Oman, +968).
- **Email** is sent by the app. **WhatsApp** (wa.me link) and **SMS** (sms: link) open with the message ready, and the user presses Send. Automatic sending comes in step 11.
- The message has a **secret link** to a page (no login) that shows the task and **whether it is done**, so the person knows if they still need to remind. It does not show the description.
- The link stops working when the user stops sharing, deletes the contact, or the task is in the trash.

### 3.3 Reminding

| Kind      | Options                                                          |
|-----------|------------------------------------------------------------------|
| **Verb**  | "Remind me when …" (e.g. when I open an app on my phone)         |
| **Timer** | **Once** (one time) · **Every** (repeat) · **In … and in …** (several times, e.g. in 1 day and in 1 hour) |

- **In … and in …** is counted from the moment the reminder is saved.
- **Every …** with no start time begins one period from now. If the app was off, missed times are skipped (no flood of reminders).
- Times use the app timezone (`APP_TIMEZONE` in `.env`, default `Asia/Muscat`).

**Verb reminders (triggers)**
- Each different verb of a user (e.g. "I open Claude") becomes a **trigger** with a **secret link**. Tasks with the same verb share it.
- A phone automation opens the link: iPhone **Shortcuts** (Automation → App → Is Opened → Get Contents of URL) or Android **MacroDroid** (Application Launched → HTTP Request).
- The app then reminds every open TO DO LIST task of that trigger.
- The link works at most once every **10 minutes** (cooldown).
- The **Triggers** page lists the links, with "Test now" and "New link" (if a link leaks).
- **"I open this app"** needs no link: the task shows at the top of the list when you open To Do.
- The phone must reach the app: a real server, or the same Wi-Fi with `php artisan serve --host=0.0.0.0` and `APP_URL` set to the computer's IP.

### 3.4 Mark Done

The user chooses one way for each task:

| Way              | Meaning                                     |
|------------------|---------------------------------------------|
| After remind     | Done automatically when the reminder is sent |
| When I click     | Done when the user clicks "Done"            |
| When I see it    | Done when the user opens the task           |

### 3.5 Default Settings per Type

| Type        | Delete           | Mark done       |
|-------------|------------------|-----------------|
| TO DO LIST  | After done       | When I click    |
| BLANK SHEET | Once read        | When I see it   |

---

## 4. Build Steps

| Step | What                                                                  | Status |
|------|-----------------------------------------------------------------------|--------|
| 0    | Laravel project, SQLite, basic tasks (create, edit, delete, done)     | Done   |
| 1    | Users: register, login, logout. Each user sees only their own tasks.  | Done   |
| 2    | Task types (TO DO LIST / BLANK SHEET) + list items                    | Done   |
| 3    | Mark done ways (after remind / when I click / when I see it)          | Done   |
| 4    | Reminders table: Once / Every / In … and in …                         | Done   |
| 5    | Send reminders by email (Scheduler + Queue)                           | Done   |
| 6    | Delete rules + Trash                                                  | Done   |
| 7    | Verb reminders: "when I open the app" + phone-automation link         | Done   |
| 8    | Web Push + install as phone app (PWA)                                 | Done   |
| 9    | Sharing: contacts, email, WhatsApp link                               | Done   |
| 10   | Priority: way order + person order, move on if not done in time       | Done   |
| 11   | SMS and automatic WhatsApp (paid provider, e.g. Twilio)               | Code ready: add Twilio keys |
| 12   | Design "A + C": Apple-like light mode, dark modern night mode, light / night button | Done |
| 13   | Arabic + English (button to switch, right-to-left for Arabic)        |        |
| 14   | API for the phone app (Laravel Sanctum), same Models (monolith, MVC) |        |
| 15   | Flutter phone app (Android / iPhone) using the API                    |        |
| 16   | Put the app on a real server with Docker (MySQL, cron, queue worker)  |        |
