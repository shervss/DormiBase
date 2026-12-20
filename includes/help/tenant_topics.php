<?php
/**
 * The manual of tenants.
 * The notes of a step are in the same order as the numbers in its screenshot.
 */
function tenant_topics(): array
{
    return [
        // -------------------------------------------------------- Getting started
        'first-login' => ['title' => 'Log in for the first time', 'category' => 'Getting started', 'icon' => 'log-in',
            'summary' => 'You do not need to register. The administrator or caretaker creates your account when you move in and gives you a username and a temporary password.',
            'steps' => [
                help_step('Log in with your temporary password', 'Open DormiBase in your browser and use the login details from the office.', 'account/login', [
                    'Type your **Username**.',
                    'Type your temporary **Password**, including the dash.',
                    'Click **Log in**.',
                    'If your login does not work, ask the office to reset your password.',
                ]),
                help_step('Choose your own password', 'You must do this before you can use DormiBase.', 'account/first-password', [
                    'Type the temporary password again in **Current password**.',
                    'Type a **New password** with at least 8 characters, then type it again in **Repeat new password**.',
                    'Click **Change password**.',
                ]),
                help_step('Start using DormiBase', 'Your dashboard opens.', 'account/first-result', [
                    'This message confirms that your new password is saved.',
                    'Use the menu to open your bills, receipts, and account.',
                ], 'Use your new password from now on. The temporary password no longer works.'),
            ]],
        'my-dashboard' => ['title' => 'Understand your dashboard', 'category' => 'Getting started', 'icon' => 'house',
            'summary' => '**My Dashboard** shows your bed, your balance, and your next due date.',
            'steps' => [
                help_step('Read your dashboard', 'This page opens after you log in. You can also click **My Dashboard** in the menu.', 'dashboard/overview', [
                    'A message appears here when your rent is due soon or overdue.',
                    '**My bed**: your room and bed. A02-B1 means Room A02, Bed 1.',
                    '**Balance**: the total that you still need to pay.',
                    '**Next due date**: when your oldest unpaid bill is due.',
                ]),
            ]],
        'reminders' => ['title' => 'Read your payment reminders', 'category' => 'Getting started', 'icon' => 'bell',
            'summary' => 'The office can send you a reminder when your rent is due soon or overdue.',
            'steps' => [
                help_step('Open your reminders', 'Reminders are on **My Dashboard**.', 'dashboard/reminders', [
                    'A red dot on the bell means you have a new reminder. Click the bell to read it.',
                    'Click **Mark as read** after reading.',
                    'The reminder shows the month, due date, and remaining balance.',
                ], 'After you click **Mark as read**, the red dot disappears. Your last five reminders stay in the list.'),
            ]],

        // -------------------------------------------------------- Rent
        'my-bills' => ['title' => 'Check your rent and balance', 'category' => 'Rent and payments', 'icon' => 'credit-card',
            'summary' => 'See each month\'s rent, its due date, and how much is left to pay.',
            'steps' => [
                help_step('Read your monthly bills', 'Click **Bills & Payments** in the menu. The newest bill is at the top.', 'rental-history/bills', [
                    '**Due date**: the last day to pay without being late.',
                    '**Rent**: the amount of that month\'s bill.',
                    '**Paid**: the payments already recorded by the office.',
                    '**Balance**: what you still need to pay for that month.',
                    '**Status**: the situation of the bill. The next topic explains each one.',
                ], '', 'Pay at the dormitory office. DormiBase does not accept online payments.'),
            ]],
        'payment-status' => ['title' => 'Understand payment statuses', 'category' => 'Rent and payments', 'icon' => 'circle-help',
            'summary' => 'Each bill has a colored status, so you know what to do.',
            'steps' => [
                help_step('Know the main statuses', 'You can see the status in **Bills & Payments**.', 'rental-history/statuses', [
                    '**Overdue**: the due date has passed and the bill still has a balance. Please pay at the office as soon as you can.',
                    '**Partially paid**: the office received part of the rent. The rest is still in your balance.',
                    '**Paid**: nothing is left to pay for that month.',
                ], '', '**Due soon** means the bill must be paid within 10 days. **Upcoming** means it is due later than that.'),
            ]],
        'payment-history' => ['title' => 'View your payment history', 'category' => 'Rent and payments', 'icon' => 'history',
            'summary' => 'Check every payment that the office recorded for you.',
            'steps' => [
                help_step('Read your payments', 'Click **Bills & Payments** and go down to **Payment history**.', 'rental-history/payments', [
                    '**Date paid**: the day the office received your payment.',
                    '**Cash Invoice No.**: the 7-digit number on your paper invoice.',
                    '**For**: the month that the payment covers.',
                    'Click **View** to open the receipt.',
                ], '', 'If a payment is missing, show your paper invoice to the office.'),
            ]],
        'my-receipts' => ['title' => 'View and download receipts', 'category' => 'Rent and payments', 'icon' => 'receipt-text',
            'summary' => 'Open or save a copy of your receipts. You can see only your own.',
            'steps' => [
                help_step('Open My Receipts', 'Click **My Receipts** in the menu.', 'receipts/list', [
                    'Find the payment by its **Cash Invoice No.**, month, or date.',
                    'Click **View** to open the receipt in a new tab.',
                    'Click **Download** to save it on your phone or computer.',
                ], '', 'A receipt appears here after the office uploads it.'),
                help_step('Check the receipt', 'This is a sample receipt. Compare yours with your paper invoice.', 'receipts/file', [
                    'The invoice number.',
                    'Your name and tenant ID.',
                    'The month that you paid for.',
                    'The amount received.',
                ]),
            ]],

        // -------------------------------------------------------- Account
        'my-information' => ['title' => 'View your information, room, and bed', 'category' => 'My account', 'icon' => 'user-round',
            'summary' => 'Check that the office has your correct details.',
            'steps' => [
                help_step('Open My Account', 'Click **My Account** in the menu.', 'account/information', [
                    'Your **Full name** and **Tenant ID**.',
                    'Your **Username** for logging in.',
                    'Your **Mobile number** and **Email address**.',
                    'Your **Floor**, **Room**, and **Bed**.',
                    'Your emergency contact.',
                ], '', 'You cannot edit these details yourself. If something is wrong, tell the administrator or caretaker.'),
            ]],
        'profile-picture' => ['title' => 'Add or change your profile picture', 'category' => 'My account', 'icon' => 'camera',
            'summary' => 'Your picture is used on your account and on your Dormitory ID. Use a clear photo of your face.',
            'steps' => [
                help_step('Choose and save a picture', 'Click **My Account** in the menu.', 'account/profile-picture', [
                    'Click **Choose File** and pick a JPG or PNG picture up to 2 MB.',
                    'Check the preview.',
                    'Click **Save picture**.',
                ]),
                help_step('Check the result', 'The new picture appears on your account.', 'account/profile-picture-result', [
                    'This message confirms that the picture is saved.',
                    'Your new picture.',
                    'Click **Remove picture** if you want to take it down.',
                ], 'Your Dormitory ID uses the new picture the next time you open it.'),
            ]],
        'dormitory-id' => ['title' => 'Get your digital Dormitory ID', 'category' => 'My account', 'icon' => 'id-card',
            'summary' => 'DormiBase makes your ID from your official records. You need a profile picture and an assigned bed.',
            'steps' => [
                help_step('Open your Dormitory ID', 'Click **My Account** and go down to **Dormitory ID**.', 'dormitory-id/buttons', [
                    'Click **Preview ID** to see it on the screen.',
                    'Click **Download as PDF** for a file that is ready to print.',
                    'Click **Download as JPG** to save it as a picture on your phone.',
                    'Click **Print ID** to print it now. Choose "Actual size" or 100%.',
                ]),
                help_step('Check the preview', 'This is a sample ID. Make sure that your own details are correct before printing.', 'dormitory-id/preview', [
                    'Your profile picture.',
                    'Your name and official dormitory details.',
                    'Click here to close the preview.',
                ], '', 'After a transfer to another bed, download your ID again because the old one shows the old bed.'),
            ]],
        'change-password' => ['title' => 'Change your password', 'category' => 'My account', 'icon' => 'key-round',
            'summary' => 'You can change your password anytime. Do not share it with anyone, even friends in your room.',
            'steps' => [
                help_step('Enter a new password', 'Click **My Account** and go down to **Change password**.', 'account/change-password', [
                    'Type your **Current password**.',
                    'Type a **New password** with at least 8 characters.',
                    'Type it again in **Repeat new password**.',
                    'Click **Change password**.',
                ], 'The message "Your password was changed." appears.', 'If you forget your password, ask the office to reset it.'),
            ]],
        'log-out' => ['title' => 'Log out', 'category' => 'My account', 'icon' => 'log-out',
            'summary' => 'Always log out when you use a shared computer or phone.',
            'steps' => [
                help_step('Log out of DormiBase', 'The button is at the bottom of the menu. On a phone, tap the menu button at the top left first.', 'account/log-out', [
                    'Click your name.',
                    'Click **Log out**.',
                ], 'The login page appears again.'),
            ]],
    ];
}

/** Common questions: [question, answer, topic that explains more] */
function tenant_faqs(): array
{
    return [
        ['How do I obtain my login credentials?', 'Ask the administrator or caretaker at the dormitory office. They create your account when you move in and give you a username and a temporary password.', 'first-login'],
        ['How do I change my password?', 'Open **My Account**, go down to **Change password**, and type your current and new passwords.', 'change-password'],
        ['Where can I check my outstanding balance?', 'It is on **My Dashboard**, in the **Balance** card. For the balance of each month, open **Bills & Payments**.', 'my-bills'],
        ['Why is my rental payment marked overdue?', 'The due date has passed and the bill still has a balance. If you already paid, show your paper invoice to the office so they can record it.', 'payment-status'],
        ['How do I download my payment receipt?', 'Open **My Receipts** and click **Download** beside the payment.', 'my-receipts'],
        ['How do I change my profile picture?', 'Open **My Account**, click **Choose File**, pick a JPG or PNG picture, then click **Save picture**.', 'profile-picture'],
        ['How do I generate and download my Dormitory ID?', 'Open **My Account** and go down to **Dormitory ID**. Click **Download as PDF** or **Download as JPG**. You need a profile picture first.', 'dormitory-id'],
        ['Who should I contact if my personal information is incorrect?', 'Tell the administrator or caretaker. Only the office can change your official details.', 'my-information'],
    ];
}
