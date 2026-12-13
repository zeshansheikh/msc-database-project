"""This section is the json version"""

"""The admin.py file expects users(username, role, password, first_name, last_name,
email, emergency_contact_email, mhwp_username, is_disabled)
and appointments(id, patient_username, mhwp_username, date, start_time, status, cancelled_by)"""

import emails
import storage
import validators
from models import MOOD_SCALE
from datetime import datetime as dt, timedelta as td

# Most patients one MHWP should have before a warning is shown
MAX_PATIENTS = 5

# Function to navigate the admin commands
def admin_commands():
    while True:
        print()
        print("Admin Commands:")
        print("1. Allocate patient to MHWP")
        print("2. Edit MHWP/Patient Information")
        print("3. Delete MHWP/Patient")
        print("4. Disable MHWP/Patient")
        print("5. Summarise")
        print("6. Log out")

        choice = input("Choose an option: ").strip()
        if not validators.valid_menu_choice(choice, 6):
            print("Invalid option.")
            continue
        choice = int(choice)

        if choice == 1:
            allocate_patient()
        elif choice == 2:
            edit_user()
        elif choice == 3:
            delete_user()
        elif choice == 4:
            disable_user()
        elif choice == 5:
            summary()
        elif choice == 6:
            return


"""This section is the code for all the admin commands"""

# Part a: Allocate patient to MHWP

def allocate_patient():
    print()
    print("Allocate a patient to MHWP:")

    patients = storage.get_all_users("patient")
    if not patients:
        print("No patients found.")
        return

    print("Patients:")
    number = 1
    for patient in patients:
        status = " Disabled" if patient.is_disabled else ""
        print(str(number) + ". " + patient.first_name + " " + patient.last_name + "/" + patient.username + status)
        number += 1

    # Choose patient
    while True:
        print("Choose the patient you want to allocate (enter the number): ")
        choice = input("Choose patient: ").strip()
        if validators.valid_menu_choice(choice, len(patients)):
            break
        print("Please enter a number from 1 to " + str(len(patients)) + ".")
    patient = patients[int(choice) - 1]

    if patient.is_disabled:
        print("Patient's account is disabled.")
        return
    if patient.mhwp_username:
        current = storage.get_user(patient.mhwp_username)
        print(patient.first_name + " " + patient.last_name + " is allocated to " + current.first_name + " " + current.last_name)

    # Choose mhwp (only active/available MHWPs can be chosen)
    mhwps = []
    for user in storage.get_all_users("mhwp"):
        if not user.is_disabled:
            mhwps.append(user)
    if not mhwps:
        print("No MHWPs available.")
        return

    # Workload balance: show each MHWP's patient count and suggest the least busy one
    suggested = least_busy_mhwp(mhwps, patient.mhwp_username)
    print("MHWPs: ")
    number = 1
    for mhwp in mhwps:
        count = len(storage.get_patients_of(mhwp.username))
        line = (str(number) + ". " + mhwp.first_name + " " + mhwp.last_name + "/" + mhwp.username
                + " - " + str(count) + " patient(s)")
        if count >= MAX_PATIENTS:
            line += " (full)"
        if suggested is not None and mhwp.username == suggested.username:
            line += " (suggested)"
        print(line)
        number += 1

    while True:
        choice = input("Choose MHWP: ").strip()
        if validators.valid_menu_choice(choice, len(mhwps)):
            break
        print("Please enter a number from 1 to " + str(len(mhwps)) + ".")
    mhwp = mhwps[int(choice) - 1]

    if patient.mhwp_username == mhwp.username:
        print("This patient has already been allocated this MHWP.")
        return

    # Warning if the chosen MHWP already has a full caseload
    if len(storage.get_patients_of(mhwp.username)) >= MAX_PATIENTS:
        print(mhwp.first_name + " " + mhwp.last_name + " already has " + str(MAX_PATIENTS)
              + " or more patients.")
        if not ask_yes_no("Allocate to them anyway? (y/n): "):
            print("No changes have been made.")
            return

    # Warning before changing MHWP.
    if patient.mhwp_username:
        print("By changing MHWP you accept that patient's booked appointments with the old MHWP will be cancelled.")
        response = ""
        while response not in ["y", "n"]:
            response = input("Accept? (y/n): ").strip().lower()
            if response not in ["y", "n"]:
                print("Please enter y or n.")
        if response == "n":
            print("No changes have been made.")
            return

    # update changes back to json (cancel appointment with old mhwp)
    for appt in storage.get_appointments_for_patient(patient.username):
        if (appt.mhwp_username == patient.mhwp_username
            and appt.date >= dt.now().strftime("%Y-%m-%d")
            and appt.status != "cancelled"):
            appt.status = "cancelled"
            appt.cancelled_by = "mhwp"
            storage.update_appointment(appt)

            # email the patient and old MHWP about the cancelled appointment
            message = ("Your appointment on " + appt.date + " at " + appt.start_time
                       + " has been cancelled because " + patient.first_name + " " + patient.last_name
                       + " has been moved to a new MHWP.")
            emails.send_email(patient.email, "TherapyLink: appointment cancelled", message)
            old_mhwp = storage.get_user(appt.mhwp_username)
            if old_mhwp is not None:
                emails.send_email(old_mhwp.email, "TherapyLink: appointment cancelled", message)
    patient.mhwp_username = mhwp.username
    storage.update_user(patient)

    print(patient.first_name + " " + patient.last_name + " is now allocated to "
    + mhwp.first_name + " " + mhwp.last_name)


# Part b: Edit MHWP/Patient's Information

def edit_user():
    print()
    print("Edit a user's information:")

    users = storage.get_all_users("mhwp") + storage.get_all_users("patient")

    if not users:
        print("No users found.")
        return
    for i in range(len(users)):
        status = " (Disabled)" if users[i].is_disabled else ""
        print(str(i + 1) + ". " + users[i].first_name + " " + users[i].last_name + "/" + users[i].username + " - " + users[i].role + status)

    while True:
        print("Choose a user to edit (0 to go back):")
        choice = input("user: ").strip()
        if validators.valid_menu_choice(choice, len(users), allow_zero=True):
            break
        print("Please enter a number from 0 to " + str(len(users)) + ".")
    if int(choice) == 0:
        return
    user = users[int(choice) - 1]

    if user.is_disabled:
        print("User's account is disabled.")
        return
    print("Editing " + user.first_name + " " + user.last_name + "/" + user.username + " - " + user.role)

    # Change first name
    print(f'(Current first name: {user.first_name})')
    new_first_name = ""
    while True:
        first_name = input("Enter a new first name: ").strip()
        if first_name == "":
            break
        if validators.valid_name(first_name):
            new_first_name = first_name
            break
        print("Invalid name.")

    # Change last name
    print(f'(Current last name: {user.last_name})')
    new_last_name = ""
    while True:
        last_name = input("Enter a new last name: ").strip()
        if last_name == "":
            break
        if validators.valid_name(last_name):
            new_last_name = last_name
            break
        print("Invalid name.")

    # change email
    print(f'(Current email: {user.email})')
    new_email = ""
    while True:
        email = input("Enter a new email: ").strip()
        if email == "":
            break
        if validators.valid_email(email):
            new_email = email
            break
        print("Invalid email.")

    # change emergency email (patients only)
    new_emergency = ""
    if user.role == "patient":
        print(f'(Current emergency email: {user.emergency_contact_email or ""})')
        own_email = new_email if new_email != "" else user.email
        while True:
            emergency = input("Enter a new emergency email: ").strip()
            if emergency == "":
                # Keeping the old one is only ok if it differs from the patient's email.
                if (user.emergency_contact_email or "").lower() != own_email.lower():
                    break
                print("The emergency email must be different from the patient's own email.")
                continue
            if not validators.valid_email(emergency):
                print("Invalid email.")
            elif emergency.lower() == own_email.lower():
                print("The emergency email must be different from the patient's own email.")
            else:
                new_emergency = emergency
                break

    # update changes back to json (NEW: first_name, last_name, email, emergency_contact_email)

    if new_first_name == "" and new_last_name == "" and new_email == "" and new_emergency == "":
        print("No changes made.")
        return
    if new_first_name != "":
        user.first_name = new_first_name
    if new_last_name != "":
        user.last_name = new_last_name
    if new_email != "":
        user.email = new_email
    if new_emergency != "":
        user.emergency_contact_email = new_emergency
    storage.update_user(user)

    print("User records have been updated.")


# Part c: Delete MHWP/Patient

def delete_user():
    print()
    print("Delete a user:")

    user = choose_user("delete")
    if user is None:
        return

    # Warning before deleting, as this cannot be undone
    if user.role == "patient":
        print("This will also delete the patient's appointments, moods, journal entries, conditions and notes.")
    else:
        print("This MHWP's upcoming appointments will be cancelled, and you can move their patients to another MHWP.")

    if not ask_yes_no("Permanently delete " + user.username + "? (y/n): "):
        print("No changes have been made.")
        return

    # Move an MHWP's patients to another MHWP before deleting them
    if user.role == "mhwp":
        if not reallocate_patients(user):
            print("Any remaining patients will be left unallocated.")

    # Find upcoming appointments first, as deleting a patient removes them
    upcoming = get_upcoming_appointments(user)

    # update changes back to json (storage also tidies up linked records)
    storage.delete_user(user.username)
    print(user.first_name + " " + user.last_name + " has been deleted.")

    # Email the other person for each cancelled appointment
    for appt in upcoming:
        if user.role == "patient":
            other = storage.get_user(appt.mhwp_username)
        else:
            other = storage.get_user(appt.patient_username)
        if other is None:
            continue

        message = ("Dear " + other.first_name + " " + other.last_name + ",\n"
                   + "Your appointment on " + appt.date + " at " + appt.start_time
                   + " has been cancelled because " + user.first_name + " " + user.last_name
                   + " is no longer registered with TherapyLink.")
        emails.send_email(other.email, "TherapyLink: appointment cancelled", message)


# Returns the user's requested or confirmed appointments from today onwards
def get_upcoming_appointments(user):
    if user.role == "patient":
        appointments = storage.get_appointments_for_patient(user.username)
    else:
        appointments = storage.get_appointments_for_mhwp(user.username)

    today = dt.now().strftime("%Y-%m-%d")
    upcoming = []
    for appt in appointments:
        if appt.date >= today and appt.status != "cancelled":
            upcoming.append(appt)
    return upcoming


# Part d: Disable MHWP/Patient

def disable_user():
    print()
    print("Disable or enable a user:")

    user = choose_user("disable or enable")
    if user is None:
        return

    # Disabled users can be enabled again
    if user.is_disabled:
        question = user.username + " is disabled. Enable this account? (y/n): "
    else:
        print("A disabled user can still log in and out, but all features are blocked.")
        question = "Disable " + user.username + "? (y/n): "

    if not ask_yes_no(question):
        print("No changes have been made.")
        return

    # update changes back to json (NEW: is_disabled)
    user.is_disabled = not user.is_disabled
    storage.update_user(user)

    if user.is_disabled:
        print(user.first_name + " " + user.last_name + " has been disabled.")
        # A disabled MHWP can't see patients, so offer to move them to another MHWP
        if user.role == "mhwp":
            reallocate_patients(user)
    else:
        print(user.first_name + " " + user.last_name + " has been enabled.")


# Extra feature: Reallocate the patients of a mhwp that has been deleted or disabled

def reallocate_patients(previous_mhwp):
    patients = storage.get_patients_of(previous_mhwp.username)
    if not patients:
        return True

    print()
    print(previous_mhwp.first_name + " " + previous_mhwp.last_name + " has " + str(len(patients)) + " patient(s) who need to be allocated a new MHWP.")

    # Check if a mhwp is available, and only allow them to replace the previous mhwp
    mhwps = []
    for mhwp in storage.get_all_users("mhwp"):
        if not mhwp.is_disabled and mhwp.username != previous_mhwp.username:
            mhwps.append(mhwp)
    if not mhwps:
        print("No available MHWPs to replace.")
        return False

    # Workload balance: show each MHWP's patient count and suggest the least busy one
    suggested = least_busy_mhwp(mhwps, previous_mhwp.username)
    print("MHWPs available: ")
    number = 1
    for mhwp in mhwps:
        count = len(storage.get_patients_of(mhwp.username))
        line = (str(number) + ". " + mhwp.first_name + " " + mhwp.last_name + "/" + mhwp.username
                + " - " + str(count) + " patient(s)")
        if count >= MAX_PATIENTS:
            line += " (full)"
        if suggested is not None and mhwp.username == suggested.username:
            line += " (suggested)"
        print(line)
        number += 1

    while True:
        print("Please choose a MHWP to allocate (0 to cancel reallocation): ")
        choice = input("MHWP: ").strip()
        if validators.valid_menu_choice(choice, len(mhwps), allow_zero=True):
            break
        print("Please enter a number from 0 to " + str(len(mhwps)) + ".")

    # Cancel any reallocation
    if int(choice) == 0:
        print("Cancelled reallocation. No changes made.")
        return False
    new_mhwp = mhwps[int(choice) - 1]

    # Warning reallocation cancels previous appointments
    print("Warning: booked appointments with " + previous_mhwp.first_name + " " + previous_mhwp.last_name + " will be cancelled.")

    # update reallocation
    for patient in patients:
        for appointment in storage.get_appointments_for_patient(patient.username):
            if (appointment.mhwp_username == previous_mhwp.username
                and appointment.date >= dt.now().strftime("%Y-%m-%d")
                and appointment.status != "cancelled"):
                appointment.status = "cancelled"
                appointment.cancelled_by = "mhwp"
                storage.update_appointment(appointment)

                # email the patient and old MHWP about the cancelled appointment
                message = ("Your appointment on " + appointment.date + " at " + appointment.start_time
                           + " has been cancelled because " + patient.first_name + " " + patient.last_name
                           + " has been moved to a new MHWP.")
                emails.send_email(patient.email, "TherapyLink: appointment cancelled", message)
                emails.send_email(previous_mhwp.email, "TherapyLink: appointment cancelled", message)
        patient.mhwp_username = new_mhwp.username
        storage.update_user(patient)
        print(patient.first_name + " " + patient.last_name + " is now allocated to "
        + new_mhwp.first_name + " " + new_mhwp.last_name)
    return True


# Part e: Summarise

def summary():
    print()
    print("TherapyLink summary:")

    patients = storage.get_all_users("patient")
    mhwps = storage.get_all_users("mhwp")

    # Dates of the current week, Monday to Sunday
    today = dt.now().date()
    monday = today - td(days=today.weekday())
    sunday = monday + td(days=6)
    week_start = monday.strftime("%Y-%m-%d")
    week_end = sunday.strftime("%Y-%m-%d")

    # Find unallocated patients and count disabled users
    unallocated = []
    for patient in patients:
        if patient.mhwp_username == "":
            unallocated.append(patient)

    disabled_count = 0
    for user in patients + mhwps:
        if user.is_disabled:
            disabled_count += 1

    print("Patients: " + str(len(patients)))
    print("MHWPs: " + str(len(mhwps)))
    print("Unallocated patients: " + str(len(unallocated)))
    print("Disabled users: " + str(disabled_count))
    print("Average mood of all patients (last 7 days): " + mood_text(average_mood(patients)))

    # Details for each MHWP
    print()
    print("MHWPs and their patients (week " + week_start + " to " + week_end + "):")
    if not mhwps:
        print("No MHWPs found.")

    total_confirmed = 0
    for mhwp in mhwps:
        status = " (Disabled)" if mhwp.is_disabled else ""
        print()
        print(mhwp.first_name + " " + mhwp.last_name + "/" + mhwp.username + status)

        # Patients allocated to this MHWP
        caseload = storage.get_patients_of(mhwp.username)
        if caseload:
            for patient in caseload:
                patient_status = " (Disabled)" if patient.is_disabled else ""
                print("  - " + patient.first_name + " " + patient.last_name + "/" + patient.username + patient_status)
        else:
            print("  - No patients allocated")

        # Count this week's bookings (cancelled ones are ignored)
        confirmed = 0
        requested = 0
        for appt in storage.get_appointments_for_mhwp(mhwp.username):
            if week_start <= appt.date <= week_end:
                if appt.status == "confirmed":
                    confirmed += 1
                elif appt.status == "requested":
                    requested += 1
        total_confirmed += confirmed

        if len(caseload) >= MAX_PATIENTS:
            print("  Number of patients: " + str(len(caseload)) + " (at or over the limit of " + str(MAX_PATIENTS) + ")")
        else:
            print("  Number of patients: " + str(len(caseload)))
        print("  Average mood (last 7 days): " + mood_text(average_mood(caseload)))
        print("  Confirmed bookings this week: " + str(confirmed))
        print("  Requests waiting this week: " + str(requested))

    print()
    print("Total confirmed bookings this week: " + str(total_confirmed))

    # Patients still waiting for an MHWP
    print()
    print("Unallocated patients:")
    if unallocated:
        for patient in unallocated:
            patient_status = " (Disabled)" if patient.is_disabled else ""
            print("  - " + patient.first_name + " " + patient.last_name + "/" + patient.username + patient_status)
    else:
        print("  - None")

    input("Press Enter to return to the admin menu.")


"""This section is the shared helper functions used by the admin commands"""

# Lists MHWPs and patients, returns the chosen user or None to go back
def choose_user(action):
    users = storage.get_all_users("mhwp") + storage.get_all_users("patient")

    if not users:
        print("No users found.")
        return None
    for i in range(len(users)):
        status = " (Disabled)" if users[i].is_disabled else ""
        print(str(i + 1) + ". " + users[i].first_name + " " + users[i].last_name + "/"
              + users[i].username + " - " + users[i].role + status)

    while True:
        print("Choose a user to " + action + " (0 to go back):")
        choice = input("user: ").strip()
        if validators.valid_menu_choice(choice, len(users), allow_zero=True):
            break
        print("Please enter a number from 0 to " + str(len(users)) + ".")
    if int(choice) == 0:
        return None
    return users[int(choice) - 1]


# Returns the active MHWP with the fewest patients, skipping the patient's current one
def least_busy_mhwp(mhwps, current_mhwp):
    best = None
    best_count = 0
    for mhwp in mhwps:
        if mhwp.username == current_mhwp:
            continue
        count = len(storage.get_patients_of(mhwp.username))
        if best is None or count < best_count:
            best = mhwp
            best_count = count
    return best


# Returns the average mood of these patients over the last 7 days, or None if there are no entries
def average_mood(patients):
    week_ago = (dt.now().date() - td(days=7)).strftime("%Y-%m-%d")
    total = 0
    count = 0
    for patient in patients:
        for entry in storage.get_moods(patient.username):
            if entry.timestamp[:10] > week_ago:
                total += entry.mood
                count += 1
    if count == 0:
        return None
    return total / count


# Turns an average mood into text, e.g. "4.2 out of 6 (Yellow, Okay)"
def mood_text(average):
    if average is None:
        return "no entries"
    colour, meaning = MOOD_SCALE[round(average)]
    return str(round(average, 1)) + " out of 6 (" + colour + ", " + meaning + ")"


# Keeps asking until the answer is y or n, returns True for y
def ask_yes_no(question):
    response = ""
    while response not in ["y", "n"]:
        response = input(question).strip().lower()
        if response not in ["y", "n"]:
            print("Please enter y or n.")
    return response == "y"