<?php
/**
 * The manual of administrators and caretakers. Parts marked $isAdmin are
 * shown only to administrators, because caretakers cannot use them.
 * The notes of a step are in the same order as the numbers in its screenshot.
 */
function staff_topics(bool $isAdmin): array
{
    $topics = [];

    // ------------------------------------------------------------ Getting started
    $topics['log-in'] = ['title' => 'Log in and find your way around', 'category' => 'Getting started', 'icon' => 'log-in',
        'summary' => 'Open DormiBase with your username and password, then use the menu to move between pages.',
        'steps' => [
            help_step('Log in', 'Open DormiBase in your browser. The login page appears first.', 'dashboard/login', [
                'Type your **Username**.',
                'Type your **Password**. It shows as dots so others cannot read it.',
                'Click **Log in**.',
            ], 'The Dashboard opens. If the username or password is wrong, the page says "Incorrect username or password." and you can try again.',
            $isAdmin ? 'If you forget your password, ask another administrator to reset it.' : 'If you forget your password, ask the administrator to reset it.'),
            help_step('Use the menu', 'The menu stays on the left side of every page. On a phone, tap the menu button at the top left to open it.', 'dashboard/menu', [
                'Click a menu item to open that page. The page you are on is green.',
                'Choose a month to see the dashboard numbers of that month.',
                'Click the bell to open **Due & Overdue**. A red dot means at least one tenant is overdue.',
                'Click **Help & User Manual** to come back to this guide.',
                'Click your name to open **My account** or **Log out**.',
            ]),
        ]];

    $topics['dashboard'] = ['title' => 'Understand the dashboard', 'category' => 'Getting started', 'icon' => 'house',
        'summary' => 'The Dashboard shows how full the dormitory is and who still needs to pay. The numbers come from your records.',
        'steps' => [
            help_step('Read the main numbers', 'The four large cards show the situation today. Click a card to open the page with the details.', 'dashboard/main-numbers', [
                '**Active tenants**: everyone who currently has a bed.',
                '**Total beds**: all beds in the dormitory.',
                '**Available beds**: beds that a new tenant can use now.',
                '**Overdue tenants**: tenants with an unpaid bill past its due date.',
            ]),
            help_step('Read the smaller numbers', 'The second row gives more details. Labels with a month follow the month that you choose at the top of the page.', 'dashboard/small-numbers', [
                '**Occupancy rate**: how many of the beds are occupied, in percent.',
                '**Paid for** the month: tenants whose bill for that month is fully paid.',
                '**Due soon tenants**: tenants whose unpaid bill is due within 10 days.',
                '**Received** in the month: all payments received in that month, even for the bills of other months.',
            ]),
            help_step('Read the charts', 'The charts show the same records as pictures.', 'dashboard/charts', [
                '**Occupancy by floor**: the green part of each bar shows the occupied beds.',
                'These numbers are the occupied beds and total beds of each floor.',
                '**Rental status**: each color is a group of tenants billed for the month.',
                'This list tells you what each color means and how many tenants are in it.',
                'This line shows how much of the month\'s rent is already paid.',
            ]),
            help_step('See who needs attention', 'The list at the bottom shows the unpaid bills with the earliest due dates.', 'dashboard/due-list', [
                'Click a name to open that tenant\'s record.',
                'The **Status** shows if the bill is overdue or due soon.',
                'Click **Remind** to send a reminder to the tenant\'s account.',
                'Click **View all** to open the complete list in **Due & Overdue**.',
            ]),
        ]];

    // ------------------------------------------------------------ Tenants
    $topics['register-tenant'] = ['title' => 'Register a new tenant', 'category' => 'Tenants', 'icon' => 'user-plus',
        'summary' => 'Add a tenant together with the emergency contact, bed, and rent. DormiBase creates the tenant\'s login for you.',
        'steps' => [
            help_step('Open the Tenants page', 'This page lists every tenant. Use it to find a tenant or add a new one.', 'tenants/list', [
                'Click **Tenants** in the menu.',
                'Click **Add tenant** to register a new tenant.',
                'Use **Search** to find a tenant by name, tenant ID, bed, or mobile number.',
                'Click **View** to open a tenant\'s record.',
            ]),
            help_step('Fill in the tenant information', 'Copy the details from the tenant\'s valid ID. Check the spelling, because the name also appears on the Dormitory ID.', 'tenants/add-information', [
                'Type the **First name** and **Last name**. The **Middle name** is optional.',
                'Type the **Mobile number**, such as 0917 123 4567. It is needed to create the username.',
                'The **Email** is optional.',
                'The **School or workplace** and **Home address** are also optional.',
            ]),
            help_step('Add the emergency contact, bed, and rent', 'Only beds that are available appear in the list, so two tenants can never get the same bed.', 'tenants/add-bed-rent', [
                'Type the **Full name**, **Relationship**, and **Phone** of the emergency contact.',
                'Choose the **Bed**. The usual rent of that room is filled in for you.',
                'Check the **Monthly rent**. You can change it for this tenant.',
                'Set the **Move-in date**, the day of the month when rent is due, and the **First month to bill**.',
                'Click **Add tenant** to save.',
            ], 'The tenant\'s record opens with the message "Tenant added and assigned to bed", and the Login details window opens. See the next topic.',
            'For a tenant who moved in long ago, enter the real move-in date, but keep the current month as the first month to bill.'),
        ]];

    $topics['tenant-login'] = ['title' => 'Give or reset a tenant\'s login', 'category' => 'Tenants', 'icon' => 'key-round',
        'summary' => 'Every tenant gets one account. The username and a temporary password are created automatically.',
        'steps' => [
            help_step('Copy the login details', 'This window opens after you add a tenant or reset a password. The temporary password is shown only once. The tenant in this picture is not real, and the login does not work.', 'tenants/login-details', [
                'The **Username** is the first letter of the first name, the last name, and the last 4 digits of the mobile number.',
                'The **Temporary password** is different for every tenant.',
                'Click **Copy Credentials** to copy both, then give them privately to the tenant.',
                'Click **Done** after you have given or written down the details.',
            ], 'At the first login, the tenant must choose a new password before using DormiBase.',
            'If two tenants would get the same username, DormiBase adds a number at the end.'),
            help_step('Reset a forgotten password', 'Open the tenant\'s record from the **Tenants** page.', 'tenants/reset-password', [
                'Check that this is the right tenant.',
                'This is the tenant\'s **Username**. It stays the same after a reset.',
                'Click **Reset password**, then click **OK** to confirm.',
            ], 'The old password stops working. The Login details window opens with a new temporary password.'),
        ]];

    $topics['tenant-record'] = ['title' => 'View and edit tenant information', 'category' => 'Tenants', 'icon' => 'square-pen',
        'summary' => 'A tenant\'s record shows everything in one place: information, bed, rent, emergency contacts, bills, and payments.',
        'steps' => [
            help_step('Read the tenant\'s record', 'On the **Tenants** page, click **View** beside the tenant.', 'tenants/record', [
                'Click **All tenants** to go back to the list.',
                'Click **Edit information** to correct the tenant\'s details.',
                'The picture, tenant ID, and contact details.',
                'The bed, rent, due day, and balance. Click **Change** to edit the rent or due day.',
                'Who to call in an emergency. Click **Add** to add another person, or the pencil to edit one.',
            ], '', 'Scroll down to see the monthly bills, payment history, and stay history.'),
            help_step('Edit the information', 'The form opens with the saved details. Change only what is wrong.', 'tenants/edit', [
                'Correct the details.',
                'Click **Save changes**.',
                'Click **Cancel** to go back without saving.',
            ], 'The record opens again with the message "Tenant information updated."',
            'Changing the mobile number does not change the username.' . ($isAdmin ? ' You can change a username in **User Accounts**.' : ' Only an administrator can change a username.')),
            help_step('Change the rent or due day', 'Click **Change** in the **Bed and rent** box.', 'tenants/rent-terms', [
                'Type the new **Monthly rent**.',
                'Type the day of the month when rent is due.',
                'Click **Save terms**.',
            ], 'The new terms apply to the next bills. Bills that already exist stay the same.'),
        ]];

    $topics['transfer'] = ['title' => 'Transfer a tenant to another bed', 'category' => 'Tenants', 'icon' => 'arrow-left-right',
        'summary' => 'Move a tenant to another available bed. The old bed becomes available right away.',
        'steps' => [
            help_step('Start the transfer', 'Open the tenant\'s record from the **Tenants** page.', 'tenants/transfer-button', [
                'Click **Transfer bed**.',
                'This is the tenant\'s current bed.',
            ]),
            help_step('Choose the new bed', 'The transfer takes effect today.', 'tenants/transfer-form', [
                'Choose the **New bed**. Only available beds are listed.',
                'Check the **Monthly rent**. Change it if the new room has a different rent.',
                'Click **Transfer tenant**.',
            ]),
            help_step('Check the result', 'The record now shows the new bed.', 'tenants/transfer-result', [
                'This message confirms the old and new beds.',
                'The new bed appears here.',
            ], 'The stay history at the bottom of the record keeps both beds. The tenant\'s Dormitory ID also shows the new bed.'),
        ]];

    $topics['move-in-out'] = ['title' => 'Record move-ins and move-outs', 'category' => 'Tenants', 'icon' => 'door-open',
        'summary' => 'A move-in is recorded when you register a tenant. When someone leaves, record the move-out so the bed becomes available.',
        'steps' => [
            help_step('Start the move-out', 'Open the tenant\'s record from the **Tenants** page.', 'tenants/move-out-button', [
                'Check the **Balance** first. The tenant should settle it before leaving.',
                'Click **Move out**.',
            ]),
            help_step('Confirm the move-out', 'Nothing is deleted. The tenant\'s records are kept.', 'tenants/move-out-form', [
                'This warning appears when the tenant still has a balance.',
                'Choose the **Move-out date**.',
                'Keep this checked to stop the tenant from logging in.',
                'Click **Move out tenant**.',
            ], 'The bed becomes available and the tenant moves to the **Moved out** list.'),
            help_step('Find moved-out tenants', 'Open the **Tenants** page.', 'tenants/moved-out-list', [
                'Click **Moved out**.',
                'Click **View** to open the old record.',
            ]),
            help_step('Record a move-in for a returning tenant', 'Open the old record and click **Assign bed**. Do not register the same person twice.', 'tenants/assign-bed', [
                'Choose an available **Bed** and check the **Monthly rent**.',
                'Set the **Move-in date**, due day, and **First month to bill**.',
                'Click **Assign bed**.',
            ], 'The tenant is active again and can log in with the same account.'),
        ]];

    // ------------------------------------------------------------ Rooms
    $topics['check-beds'] = ['title' => 'Check rooms and available beds', 'category' => 'Rooms & Beds', 'icon' => 'bed',
        'summary' => 'See every room by floor and find a free bed quickly.',
        'steps' => [
            help_step('Find an available bed', 'Click **Rooms & Beds** in the menu.', 'rooms/list', [
                'Click **With available beds** to hide full rooms.',
                'These colors show if a bed is available, occupied, or under maintenance.',
                'The number of rooms and available beds on each floor.',
                'Click a room to see its beds and tenants.',
            ]),
            help_step('Open a room', 'This page shows who uses each bed.', 'rooms/room', [
                'The **Status** of each bed.',
                'Click a name to open that tenant\'s record.',
                'Click **Add tenant** to register a tenant for that bed.',
                'The **Room logbook** lists everyone who has stayed in this room.',
            ]),
        ]];

    if ($isAdmin) {
        $topics['manage-rooms'] = ['title' => 'Manage rooms and bed capacity', 'category' => 'Rooms & Beds', 'icon' => 'bed-double',
            'summary' => 'Add rooms and beds, change the usual rent of a room, or mark a bed as under maintenance. Only administrators can do this.',
            'steps' => [
                help_step('Add a room', 'On the **Rooms & Beds** page, click **Add room** at the top right.', 'rooms/add-room', [
                    'Choose the **Floor**. The next room number on that floor is used.',
                    'Type the **Number of beds**, from 1 to 12.',
                    'Type the **Monthly rent per bed**.',
                    'Click **Add room**.',
                ], 'A message shows the new room number and its number of beds.'),
                help_step('Change the room or its beds', 'Open a room by clicking it on the **Rooms & Beds** page.', 'rooms/manage-room', [
                    'Type a new rent and click **Update rent**. It applies to new tenants of this room.',
                    'Click **Add bed** to add one bed.',
                    'Click **Remove room** to delete a room that was never used.',
                    'Click **Set maintenance** when a bed cannot be used. Click **Mark available** when it is ready again.',
                    'Click **Remove** to delete a bed that was never used.',
                ], '', 'Rooms and beds with tenant records cannot be removed. Set the empty beds to maintenance instead.'),
            ]];
    }

    // ------------------------------------------------------------ Payments
    $topics['record-payment'] = ['title' => 'Record a rental payment', 'category' => 'Payments & Receipts', 'icon' => 'credit-card',
        'summary' => 'Record a payment after you receive the money and write the paper cash invoice. DormiBase does not collect money online.',
        'steps' => [
            help_step('Find the bill', 'Click **Payment Records** in the menu. Unpaid bills are listed first.', 'payments/bills', [
                'Stay on **Monthly bills**.',
                'Type a tenant\'s name and click **Search**. It looks in all months.',
                'Or choose a month to see all of its bills.',
                'Click **Record payment** beside the bill.',
            ]),
            help_step('Enter the payment', 'The window shows the tenant, month, and balance. Copy the details from the paper cash invoice.', 'payments/record-form', [
                'Check the **Amount paid**. The full balance is filled in for you.',
                'Choose the **Payment date**.',
                'Choose the **Method**: Cash, GCash, Bank Transfer, or Other.',
                'Type the **Cash Invoice No.** with all 7 digits, including the zeros in front.',
                'Choose a photo or PDF of the **Receipt**. This is optional, and you can add it later.',
                'Click **Save payment**.',
            ]),
            help_step('Check the result', 'The bill is updated right away.', 'payments/record-result', [
                'This message confirms the amount and the tenant.',
                'The invoice number appears under the paid amount.',
                'The balance is now zero and the status is **Paid**.',
            ], 'The tenant sees the payment in **Bills & Payments**.'),
        ]];

    $topics['partial-payment'] = ['title' => 'Partial payments and invoice numbers', 'category' => 'Payments & Receipts', 'icon' => 'coins',
        'summary' => 'A tenant can pay a bill in parts. Every payment needs its own 7-digit cash invoice number.',
        'steps' => [
            help_step('Record a partial payment', 'Click **Record payment** beside the bill.', 'payments/partial-form', [
                'This is the balance that must still be paid.',
                'Type the smaller amount that you received.',
                'Type the 7-digit number of this payment\'s paper invoice.',
                'Click **Save payment**.',
            ]),
            help_step('Check the remaining balance', 'The bill stays open until everything is paid.', 'payments/partial-result', [
                'The amount paid so far and its invoice number.',
                'The **Balance** that is left.',
                'The bill is marked **Partially paid**.',
                'Click **Record payment** again when the tenant pays the rest.',
            ]),
            help_step('Correct an invoice number that is already used', 'Each number can be used for only one payment. This prevents recording the same invoice twice.', 'payments/duplicate-invoice', [
                'This message appears when the number is already used. The payment was not saved. Check the paper invoice and record it again.',
            ], '', 'The number must have exactly 7 digits. Write 123 as 0000123.'),
        ]];

    $topics['payment-history'] = ['title' => 'Find a past payment', 'category' => 'Payments & Receipts', 'icon' => 'search',
        'summary' => 'Look up any payment by cash invoice number, tenant, bed, date, or method.',
        'steps' => [
            help_step('Search the payment history', 'Click **Payment Records** in the menu.', 'payments/history-search', [
                'Click **Payment history**.',
                'Type the cash invoice number or tenant\'s name, then click **Search**. All months are searched.',
                'Click **Clear search** to see the monthly list again.',
                'The matching payment appears here.',
                'Click **View** to open the receipt.',
            ]),
        ]];

    if ($isAdmin) {
        $topics['correct-payment'] = ['title' => 'Correct a payment or bill', 'category' => 'Payments & Receipts', 'icon' => 'eraser',
            'summary' => 'Payments are never deleted. An administrator can void a wrong payment or adjust the amount of a bill.',
            'steps' => [
                help_step('Void a wrong payment', 'Open **Payment Records**, click **Payment history**, then click **Void** beside the payment.', 'payments/void', [
                    'Check that this is the wrong payment.',
                    'Type the **Reason**.',
                    'Click **Void payment**.',
                ], 'The payment stays in the history, crossed out, and its amount returns to the tenant\'s balance.', 'After a payment is voided, the same invoice number can be used again for the correct entry.'),
                help_step('Adjust a bill', 'On **Monthly bills**, click **Adjust** beside an unpaid bill. Use this for a special case, such as a half-month stay.', 'payments/adjust', [
                    'Type the **New bill amount**. It cannot be less than what was already paid.',
                    'Type the **Reason**. It appears under the tenant\'s name in the list.',
                    'Click **Save amount**.',
                ]),
            ]];
    }

    $topics['receipts'] = ['title' => 'Upload and manage receipts', 'category' => 'Payments & Receipts', 'icon' => 'receipt-text',
        'summary' => 'Attach a photo or PDF of the paper receipt to a payment. The tenant can then view and download it.',
        'steps' => [
            help_step('Find payments without a receipt', 'Click **Receipts** in the menu.', 'receipts/missing', [
                'Click **Payments without a receipt**.',
                'Click **Upload** beside the payment.',
            ]),
            help_step('Upload the receipt', 'Use a clear photo where the invoice number can be read.', 'receipts/upload', [
                'Check the tenant and amount.',
                'Choose the file. It can be a JPG, PNG, or PDF up to 5 MB.',
                'Click **Upload receipt**.',
            ], 'The message "Receipt uploaded. The tenant can now view it." appears.'),
            help_step('Manage uploaded receipts', 'Open **Uploaded receipts** to see every file.', 'receipts/list', array_merge([
                'Use **Search** to find a receipt by invoice number, tenant, or date.',
                'Click **View** to open the file, or **Download** to save a copy.',
                'Click **Replace** to upload a better file for the same payment.',
            ], $isAdmin ? ['Click **Delete** to remove a wrong file. The payment itself stays.'] : [])),
        ]];

    // ------------------------------------------------------------ Due and reminders
    $topics['due-overdue'] = ['title' => 'Monitor due and overdue rent', 'category' => 'Due & Reminders', 'icon' => 'circle-alert',
        'summary' => 'See all unpaid bills that need attention, with the oldest first.',
        'steps' => [
            help_step('Read the unpaid bills', 'Click **Due & Overdue** in the menu.', 'due/list', [
                '**Overdue**: the number of late bills and their total balance.',
                '**Due soon**: bills that must be paid within 10 days.',
                'The due date and how many days late the payment is.',
                'The **Status**. **Partially paid** means some of the rent was received.',
                'Click **Record payment** when the tenant pays.',
            ], '', 'A bill becomes overdue the day after its due date if it still has a balance. You do not need to mark it yourself.'),
        ]];

    $topics['reminders'] = ['title' => 'Send rental reminders', 'category' => 'Due & Reminders', 'icon' => 'bell-ring',
        'summary' => 'A reminder appears in the tenant\'s DormiBase account. It is not sent by text message or email.',
        'steps' => [
            help_step('Send a reminder', 'Click **Due & Overdue** in the menu.', 'due/remind', [
                'Click **Remind all** to remind everyone in the list who was not reminded today.',
                '**Last reminder** shows when the tenant was last reminded.',
                'Click **Remind** to remind one tenant.',
            ]),
            help_step('Check the result', 'DormiBase writes the message for you, with the month, due date, and balance.', 'due/remind-result', [
                'This message confirms that the reminder was sent.',
                'The date of the reminder appears here.',
            ], 'The tenant sees a red dot on the bell and the message on their dashboard.'),
        ]];

    // ------------------------------------------------------------ Reports
    $topics['reports'] = ['title' => 'View, print, and export reports', 'category' => 'Reports', 'icon' => 'chart-no-axes-column',
        'summary' => 'Eight reports cover collections, payments, balances, tenants, beds, and move-ins. The table, totals, and chart always follow your filters.',
        'steps' => [
            help_step('Choose a report and filters', 'Click **Reports** in the menu.', 'reports/filters', [
                'Choose a report.',
                'Choose a month, or set a **From date** and **To date**.',
                'Narrow the report to a floor, room, or tenant.',
                'Choose a **Payment status** if you need only one group.',
                'Click **Apply** to update the report, or **Clear** to remove the filters.',
            ]),
            help_step('Read, print, or export', 'The title shows the filters that you chose.', 'reports/summary', [
                'The report\'s name and period.',
                'Click **Download CSV** to save the rows for Excel.',
                'Click **Print**. To save a PDF, choose "Save as PDF" in the print window.',
                'The totals of the report.',
                'The chart of the same records.',
            ]),
            help_step('Read the table', 'All matching records are listed below the chart.', 'reports/table', [
                'Click a tenant\'s name to open the record.',
                'The **Total** row adds all pages of the table, not only the rows on the screen.',
                'This note explains how the numbers are counted.',
            ]),
        ]];

    // ------------------------------------------------------------ Accounts
    if ($isAdmin) {
        $topics['user-accounts'] = ['title' => 'Manage user accounts', 'category' => 'Accounts', 'icon' => 'users-round',
            'summary' => 'Add staff accounts, reset passwords, change usernames, and disable accounts. Tenant accounts are created when you register a tenant.',
            'steps' => [
                help_step('Open User Accounts', 'Click **User Accounts** in the menu.', 'accounts/list', [
                    'Click **Add staff account** to add an administrator or caretaker.',
                    'Use **Search** to find an account.',
                    'Click **Reset password** to create a new temporary password.',
                    'Click **Change username** to give the account another username.',
                    'Click **Disable** to stop an account from logging in. Click **Enable** to allow it again.',
                ], '', 'You cannot disable your own account, so there is always one working administrator.'),
                help_step('Add a staff account', 'Give each staff member their own account. Do not share one login.', 'accounts/add-staff', [
                    'Choose the **Role**. A caretaker cannot manage accounts, change rooms, or correct payments.',
                    'Type the **Full name**.',
                    'Type a **Username** with 3 or more characters.',
                    'Click **Create account**.',
                ], 'The Login details window opens with a temporary password. Give it privately to the staff member, who must change it at the first login.'),
                help_step('Change a username', 'Click **Change username** beside the account.', 'accounts/change-username', [
                    'Check the name of the account.',
                    'Type the new **Username**.',
                    'Click **Save username**, then tell the user about the change.',
                ]),
            ]];
    }

    $topics['my-account'] = ['title' => 'Change your own password', 'category' => 'Accounts', 'icon' => 'user-round',
        'summary' => 'Change your password regularly and never share it.',
        'steps' => [
            help_step('Open My Account', 'Click your name at the bottom of the menu, then click **My account**.', 'account/change-password', [
                'Your name, username, and role.',
                'Type your **Current password**.',
                'Type a **New password** with at least 8 characters, then type it again in **Repeat new password**.',
                'Click **Change password**.',
            ], 'The message "Your password was changed." appears. Use the new password the next time you log in.'),
        ]];

    $topics['log-out'] = ['title' => 'Log out', 'category' => 'Accounts', 'icon' => 'log-out',
        'summary' => 'Always log out when you leave the computer, so no one else can use your account.',
        'steps' => [
            help_step('Log out of DormiBase', 'The button is at the bottom of the menu.', 'account/log-out', [
                'Click your name.',
                'Click **Log out**.',
            ], 'The login page appears again.'),
        ]];

    return $topics;
}

/** Common questions: [question, answer, topic that explains more] */
function staff_faqs(bool $isAdmin): array
{
    return [
        ['How do I register a new tenant?', 'Open **Tenants** and click **Add tenant**. Fill in the tenant information, emergency contact, bed, and rent, then click **Add tenant** at the bottom.', 'register-tenant'],
        ['How are tenant usernames generated?', 'DormiBase joins the first letter of the first name, the last name, and the last 4 digits of the mobile number. Maria Santos with 0917 000 1234 becomes msantos1234. If it is already used, a number is added at the end.', 'tenant-login'],
        ['How do I reset a tenant\'s password?', 'Open the tenant\'s record and click **Reset password**. A new temporary password is shown once. The tenant must change it at the next login.', 'tenant-login'],
        ['How do I check available beds?', 'Open **Rooms & Beds** and click **With available beds**. Green beds are available.', 'check-beds'],
        ['How do I record a partial payment?', 'Click **Record payment** beside the bill and type the smaller amount. The bill becomes **Partially paid** and keeps the remaining balance.', 'partial-payment'],
        ['How do I upload a payment receipt?', 'Choose the file while recording the payment, or open **Receipts**, click **Payments without a receipt**, and click **Upload**.', 'receipts'],
        ['How does DormiBase determine overdue payments?', 'A bill is overdue when its due date has passed and it still has a balance. A bill due within 10 days is shown as **Due soon**. This happens automatically.', 'due-overdue'],
        ['How do I send a rental reminder?', 'Open **Due & Overdue** and click **Remind** beside the tenant, or **Remind all**. The reminder appears in the tenant\'s account.', 'reminders'],
        $isAdmin
            ? ['I recorded a wrong payment. What should I do?', 'Open **Payment history**, click **Void** beside the payment, and type the reason. Then record the correct payment.', 'correct-payment']
            : ['I recorded a wrong payment. What should I do?', 'Ask an administrator to void it. Then record the correct payment.', 'record-payment'],
    ];
}
