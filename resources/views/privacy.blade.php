<x-guest-layout>
    <div class="space-y-6 text-sm text-gray-300">

        <div>
            <h1 class="text-xl font-bold text-white mb-1">Privacy Notice</h1>
            <p class="text-xs text-gray-500">Last updated: {{ date('d F Y') }}</p>
        </div>

        <section class="space-y-2">
            <h2 class="text-sm font-semibold text-white uppercase tracking-wide">1. Who We Are</h2>
            <p>{{ config('app.name') }} is a logistics coordination tool used by members of our organisation to manage show travel and car-sharing. The organisation acts as the Data Controller for all personal data processed through this application.</p>
            <p>For privacy queries, contact your Reeve or group administrator.</p>
        </section>

        <section class="space-y-2">
            <h2 class="text-sm font-semibold text-white uppercase tracking-wide">2. What Data We Hold</h2>
            <ul class="list-disc pl-5 space-y-1 text-gray-400">
                <li><span class="text-gray-200">Name</span> — to identify you within the system</li>
                <li><span class="text-gray-200">Email address</span> — for account login and notifications</li>
                <li><span class="text-gray-200">Username</span> — alternative login credential</li>
                <li><span class="text-gray-200">Pickup locations</span> — home or other addresses you choose to save</li>
                <li><span class="text-gray-200">Driving preferences</span> — whether you are willing to drive, your vehicle's seats and fuel efficiency</li>
                <li><span class="text-gray-200">Show sign-up history</span> — shows you attended and your role (driver/passenger)</li>
                <li><span class="text-gray-200">Passenger avoid list</span> — names you have chosen not to travel with</li>
                <li><span class="text-gray-200">Session data</span> — IP address and browser information, retained only for the duration of your login session</li>
            </ul>
            <p class="text-gray-500 text-xs mt-1">All personally identifiable fields are encrypted at rest in the database using AES-256 encryption.</p>
        </section>

        <section class="space-y-2">
            <h2 class="text-sm font-semibold text-white uppercase tracking-wide">3. Why We Process It &amp; Lawful Basis</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-white/10 text-gray-400">
                            <th class="text-left py-2 pr-4 font-medium">Purpose</th>
                            <th class="text-left py-2 font-medium">Lawful Basis (UK GDPR Art. 6)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5 text-gray-300">
                        <tr>
                            <td class="py-2 pr-4">Account login and access control</td>
                            <td class="py-2">Legitimate interests — operating a members-only system</td>
                        </tr>
                        <tr>
                            <td class="py-2 pr-4">Car-share matching and route optimisation</td>
                            <td class="py-2">Legitimate interests — coordinating group travel efficiently</td>
                        </tr>
                        <tr>
                            <td class="py-2 pr-4">Sending show notifications</td>
                            <td class="py-2">Legitimate interests — keeping members informed of relevant events</td>
                        </tr>
                        <tr>
                            <td class="py-2 pr-4">Fuel cost calculation</td>
                            <td class="py-2">Legitimate interests — fair reimbursement of travel costs</td>
                        </tr>
                        <tr>
                            <td class="py-2 pr-4">Passenger avoid list</td>
                            <td class="py-2">Consent — you choose to add names; you can remove them at any time</td>
                        </tr>
                        <tr>
                            <td class="py-2 pr-4">Audit logging</td>
                            <td class="py-2">Legitimate interests — security and accountability</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="text-sm font-semibold text-white uppercase tracking-wide">4. How Long We Keep Data</h2>
            <ul class="list-disc pl-5 space-y-1 text-gray-400">
                <li>Active accounts — for as long as your membership continues</li>
                <li>Deleted accounts — personal data is anonymised immediately on deletion; the anonymised record is permanently removed after 12 months</li>
                <li>Show history — retained indefinitely in anonymised form for operational records</li>
                <li>Session data — purged automatically when your session expires</li>
                <li>Password reset tokens — deleted within 2 hours of creation</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-sm font-semibold text-white uppercase tracking-wide">5. Who We Share Data With</h2>
            <p>We do not sell or share your personal data with third parties for marketing purposes. Data may be visible to:</p>
            <ul class="list-disc pl-5 space-y-1 text-gray-400">
                <li>Your group's Reeve and Group Head (for logistics management)</li>
                <li>System administrators (super-admins)</li>
                <li>Other members within your group — only your name, and only in the context of show sign-ups and car-sharing</li>
            </ul>
            <p>Hosting infrastructure is subject to its own data processing agreements.</p>
        </section>

        <section class="space-y-2">
            <h2 class="text-sm font-semibold text-white uppercase tracking-wide">6. Your Rights</h2>
            <p>Under UK GDPR you have the right to:</p>
            <ul class="list-disc pl-5 space-y-1 text-gray-400">
                <li><span class="text-gray-200">Access</span> — request a copy of all data held about you</li>
                <li><span class="text-gray-200">Rectification</span> — correct inaccurate data via My Account</li>
                <li><span class="text-gray-200">Erasure</span> — permanently delete your account and all associated personal data</li>
                <li><span class="text-gray-200">Portability</span> — download your data in machine-readable format (JSON)</li>
                <li><span class="text-gray-200">Restriction</span> — ask us to pause processing in certain circumstances</li>
                <li><span class="text-gray-200">Objection</span> — object to processing based on legitimate interests</li>
            </ul>
        </section>

        <section class="space-y-2">
            <h2 class="text-sm font-semibold text-white uppercase tracking-wide">7. Exercising Your Rights</h2>
            <p>You can exercise most rights directly from your <strong class="text-white">My Account</strong> page:</p>
            <ul class="list-disc pl-5 space-y-1 text-gray-400">
                <li><span class="text-gray-200">Download your data</span> — use the "Export my data" button</li>
                <li><span class="text-gray-200">Delete your account</span> — use the "Delete my account" button; this is immediate and irreversible</li>
                <li><span class="text-gray-200">Update your data</span> — edit directly in My Account</li>
            </ul>
            <p>For requests that cannot be completed in-app, contact your Reeve or a system administrator.</p>
            <p>You also have the right to lodge a complaint with the <strong class="text-white">Information Commissioner's Office (ICO)</strong> at <span class="text-amber-400">ico.org.uk</span>.</p>
        </section>

        <section class="space-y-2">
            <h2 class="text-sm font-semibold text-white uppercase tracking-wide">8. Cookies &amp; Sessions</h2>
            <p>This application uses a single, strictly necessary session cookie to keep you logged in. No analytics, advertising, or tracking cookies are used. No consent is required for strictly necessary cookies under UK GDPR.</p>
        </section>

    </div>
</x-guest-layout>
