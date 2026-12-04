<?php
/**
 * Reusable "Join the KrossKhana Community" Event Subscription Form
 *
 * Expected optional variables before include:
 * - $subscribeFormId (string)
 * - $subscribeMessageId (string)
 * - $subscribeSourceTag (string)
 * - $subscribeHeading (string)
 */
$formId = $subscribeFormId ?? 'community-subscribe-form';
$messageId = $subscribeMessageId ?? ($formId . '-message');
$sourceTag = $subscribeSourceTag ?? 'KrossKhana Event Community';
$heading = $subscribeHeading ?? 'Join the KrossKhana Community';

$eventInterestOptions = [
    'Car shows & exhibitions',
    'Car meets & hangouts',
    'Cruises & road trips',
    'Drag racing',
    'Drifting',
    'Track days',
    'Rallies',
    'Karting',
    'Car photography & content sessions',
    'Motorsport watch parties (F1, etc.)',
    'Other'
];

$involvementOptions = [
    "I'll come watch and vibe",
    'I want to show my car',
    'I want to compete / drive',
    'I want to volunteer or create content',
    'I want to partner or sponsor'
];

$locationOptions = [
    'Abuja',
    'Lagos',
    'Port Harcourt',
    'Kano',
    'Other'
];
?>
<div class="bg-white/5 backdrop-blur-xl rounded-3xl p-6 sm:p-10 border border-white/15 shadow-2xl">
    <div class="mb-8">
        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-red-600/20 text-red-400 border border-red-500/30 mb-3">
            <i class="fas fa-flag-checkered"></i>
            <span>Event &amp; Community Access</span>
        </div>
        <h3 class="text-2xl sm:text-3xl font-black text-white font-orbitron tracking-tight">
            <?php echo htmlspecialchars($heading, ENT_QUOTES, 'UTF-8'); ?>
        </h3>
        <p class="text-sm sm:text-base text-gray-300 mt-3 leading-relaxed max-w-3xl">
            Love cars? You're in the right place. KrossKhana is building a vibrant, responsible and inclusive car culture in Nigeria, and we want you in it. Drop your details to get first word on our meets, events and experiences, and tell us what you'd love to see next. Takes under a minute.
        </p>
        <p class="text-xs text-gray-400 mt-2"><span class="text-red-400">*</span> Indicates required question</p>
    </div>

    <form id="<?php echo htmlspecialchars($formId, ENT_QUOTES, 'UTF-8'); ?>" class="space-y-8 relative kk-community-subscribe-form" novalidate>
        <?php echo renderBotShieldFields('newsletter'); ?>
        <input type="hidden" name="form_mode" value="event_community" />
        <input type="hidden" name="source_tag" value="<?php echo htmlspecialchars($sourceTag, ENT_QUOTES, 'UTF-8'); ?>" />

        <!-- Contact Details -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div>
                <label for="<?php echo htmlspecialchars($formId . '-name', ENT_QUOTES, 'UTF-8'); ?>" class="block text-sm font-semibold text-white mb-2">
                    Full name <span class="text-red-400">*</span>
                </label>
                <input
                    id="<?php echo htmlspecialchars($formId . '-name', ENT_QUOTES, 'UTF-8'); ?>"
                    type="text"
                    name="name"
                    required
                    placeholder="Your full name"
                    class="w-full px-4 py-3 bg-black/60 border border-white/15 rounded-xl text-sm text-white placeholder-gray-400 focus:outline-none focus:border-red-500 transition-colors"
                />
            </div>

            <div>
                <label for="<?php echo htmlspecialchars($formId . '-email', ENT_QUOTES, 'UTF-8'); ?>" class="block text-sm font-semibold text-white mb-2">
                    Email address <span class="text-red-400">*</span>
                </label>
                <input
                    id="<?php echo htmlspecialchars($formId . '-email', ENT_QUOTES, 'UTF-8'); ?>"
                    type="email"
                    name="email"
                    required
                    placeholder="you@example.com"
                    class="w-full px-4 py-3 bg-black/60 border border-white/15 rounded-xl text-sm text-white placeholder-gray-400 focus:outline-none focus:border-red-500 transition-colors"
                />
            </div>

            <div>
                <label for="<?php echo htmlspecialchars($formId . '-whatsapp', ENT_QUOTES, 'UTF-8'); ?>" class="block text-sm font-semibold text-white mb-2">
                    WhatsApp number <span class="text-red-400">*</span>
                </label>
                <input
                    id="<?php echo htmlspecialchars($formId . '-whatsapp', ENT_QUOTES, 'UTF-8'); ?>"
                    type="tel"
                    name="whatsapp_number"
                    required
                    placeholder="+234 803 000 0000"
                    class="w-full px-4 py-3 bg-black/60 border border-white/15 rounded-xl text-sm text-white placeholder-gray-400 focus:outline-none focus:border-red-500 transition-colors"
                />
                <p class="text-[11px] text-gray-400 mt-1">With country code, e.g. +234 803 000 0000</p>
            </div>
        </div>

        <!-- Event Interests -->
        <div class="pt-6 border-t border-white/10">
            <div class="flex flex-col sm:flex-row sm:items-baseline sm:justify-between gap-1 mb-3">
                <label class="block text-sm font-semibold text-white">
                    Which motorsport and car-culture events do you enjoy, or want to see from KrossKhana? <span class="text-red-400">*</span>
                </label>
                <span class="text-xs text-gray-400">Select all that apply</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5" data-interests-group>
                <?php foreach ($eventInterestOptions as $idx => $interest):
                    $isOther = ($interest === 'Other');
                ?>
                <label class="flex items-start gap-3 p-3.5 rounded-xl bg-black/40 border border-white/10 hover:border-white/30 hover:bg-white/5 transition-all cursor-pointer select-none">
                    <input
                        type="checkbox"
                        name="event_interests[]"
                        value="<?php echo htmlspecialchars($interest, ENT_QUOTES, 'UTF-8'); ?>"
                        class="mt-0.5 w-4 h-4 rounded border-white/30 bg-black/60 text-red-600 focus:ring-red-500 focus:ring-offset-0 shrink-0 <?php echo $isOther ? 'kk-other-interest-toggle' : ''; ?>"
                    />
                    <span class="text-xs sm:text-sm text-gray-200 leading-snug"><?php echo htmlspecialchars($interest, ENT_QUOTES, 'UTF-8'); ?></span>
                </label>
                <?php endforeach; ?>
            </div>

            <div class="mt-3 hidden" data-other-interest-wrap>
                <input
                    type="text"
                    name="event_interests_other"
                    placeholder="Tell us what other motorsport or car-culture event you'd love to see..."
                    class="w-full px-4 py-2.5 bg-black/60 border border-white/15 rounded-xl text-sm text-white placeholder-gray-400 focus:outline-none focus:border-red-500 transition-colors"
                />
            </div>
        </div>

        <!-- Involvement Level & Car / Location -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 pt-6 border-t border-white/10">
            <!-- How involved -->
            <div>
                <label class="block text-sm font-semibold text-white mb-3">
                    How involved do you want to be? <span class="text-red-400">*</span>
                </label>
                <div class="space-y-2.5">
                    <?php foreach ($involvementOptions as $opt): ?>
                    <label class="flex items-center gap-3 p-3.5 rounded-xl bg-black/40 border border-white/10 hover:border-white/30 hover:bg-white/5 transition-all cursor-pointer select-none">
                        <input
                            type="radio"
                            name="involvement_level"
                            value="<?php echo htmlspecialchars($opt, ENT_QUOTES, 'UTF-8'); ?>"
                            required
                            class="w-4 h-4 border-white/30 bg-black/60 text-red-600 focus:ring-red-500 focus:ring-offset-0 shrink-0"
                        />
                        <span class="text-xs sm:text-sm text-gray-200"><?php echo htmlspecialchars($opt, ENT_QUOTES, 'UTF-8'); ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Location & Car -->
            <div class="space-y-6">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <label class="block text-sm font-semibold text-white">
                            Where are you based? <span class="text-xs font-normal text-gray-400">(Optional)</span>
                        </label>
                        <button type="button" class="text-[11px] text-gray-400 hover:text-white underline hidden" data-clear-location>
                            Clear selection
                        </button>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                        <?php foreach ($locationOptions as $loc): ?>
                        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-black/40 border border-white/10 hover:border-white/30 hover:bg-white/5 transition-all cursor-pointer select-none">
                            <input
                                type="radio"
                                name="location"
                                value="<?php echo htmlspecialchars($loc, ENT_QUOTES, 'UTF-8'); ?>"
                                class="w-4 h-4 border-white/30 bg-black/60 text-red-600 focus:ring-red-500 focus:ring-offset-0 shrink-0 kk-location-radio"
                            />
                            <span class="text-xs sm:text-sm text-gray-200"><?php echo htmlspecialchars($loc, ENT_QUOTES, 'UTF-8'); ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="mt-3 hidden" data-other-location-wrap>
                        <input
                            type="text"
                            name="location_other"
                            placeholder="Enter your city or state..."
                            class="w-full px-4 py-2.5 bg-black/60 border border-white/15 rounded-xl text-sm text-white placeholder-gray-400 focus:outline-none focus:border-red-500 transition-colors"
                        />
                    </div>
                </div>

                <div>
                    <label for="<?php echo htmlspecialchars($formId . '-car', ENT_QUOTES, 'UTF-8'); ?>" class="block text-sm font-semibold text-white mb-2">
                        Do you own a car you'd love to show off? Tell us the make and model. <span class="text-xs font-normal text-gray-400">(Optional)</span>
                    </label>
                    <input
                        id="<?php echo htmlspecialchars($formId . '-car', ENT_QUOTES, 'UTF-8'); ?>"
                        type="text"
                        name="car_make_model"
                        placeholder="e.g. 2018 BMW M3, Lexus IS350, Toyota Supra..."
                        class="w-full px-4 py-3 bg-black/60 border border-white/15 rounded-xl text-sm text-white placeholder-gray-400 focus:outline-none focus:border-red-500 transition-colors"
                    />
                </div>
            </div>
        </div>

        <!-- Additional Notes -->
        <div class="pt-6 border-t border-white/10">
            <label for="<?php echo htmlspecialchars($formId . '-notes', ENT_QUOTES, 'UTF-8'); ?>" class="block text-sm font-semibold text-white mb-2">
                Anything else you'd like us to know or see? <span class="text-xs font-normal text-gray-400">(Optional)</span>
            </label>
            <textarea
                id="<?php echo htmlspecialchars($formId . '-notes', ENT_QUOTES, 'UTF-8'); ?>"
                name="additional_notes"
                rows="3"
                placeholder="Share your ideas, experiences you want at KrossKhana, or questions..."
                class="w-full px-4 py-3 bg-black/60 border border-white/15 rounded-xl text-sm text-white placeholder-gray-400 focus:outline-none focus:border-red-500 transition-colors resize-y"
            ></textarea>
        </div>

        <!-- Keep in Touch & Privacy Policy Consent -->
        <div class="pt-6 border-t border-white/10 space-y-4">
            <div>
                <p class="text-sm font-semibold text-white mb-2.5">
                    Can we keep in touch? <span class="text-red-400">*</span>
                </p>
                <label class="flex items-start gap-3 p-4 rounded-xl bg-black/40 border border-white/15 hover:border-white/30 transition-colors cursor-pointer">
                    <input
                        type="checkbox"
                        name="keep_in_touch_consent"
                        value="1"
                        required
                        class="mt-0.5 w-4 h-4 rounded border-white/30 bg-black/60 text-red-600 focus:ring-red-500 focus:ring-offset-0 shrink-0"
                    />
                    <span class="text-xs sm:text-sm text-gray-200 leading-relaxed">
                        Yes, I'm happy for KrossKhana to contact me by WhatsApp and email about events and community updates.
                    </span>
                </label>
            </div>

            <div>
                <label class="flex items-start gap-3 p-4 rounded-xl bg-black/40 border border-white/15 hover:border-white/30 transition-colors cursor-pointer">
                    <input
                        type="checkbox"
                        name="privacy_consent"
                        value="1"
                        required
                        class="mt-0.5 w-4 h-4 rounded border-white/30 bg-black/60 text-red-600 focus:ring-red-500 focus:ring-offset-0 shrink-0"
                    />
                    <span class="text-xs sm:text-sm text-gray-200 leading-relaxed">
                        I have read and agree to the <a href="privacy-policy.php" target="_blank" rel="noopener noreferrer" class="text-red-400 hover:text-red-300 underline font-semibold">Privacy Policy</a> and consent to Krosskhana Motorsports collecting and processing my details for event subscriptions and community updates. <span class="text-red-400">*</span>
                    </span>
                </label>
            </div>
        </div>

        <!-- Feedback Message -->
        <div id="<?php echo htmlspecialchars($messageId, ENT_QUOTES, 'UTF-8'); ?>" class="hidden text-sm"></div>

        <!-- Submit -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-2">
            <p class="text-xs text-gray-400">
                <i class="fas fa-lock mr-1.5 text-gray-500"></i>We respect your privacy. You can opt out anytime.
            </p>
            <button
                type="submit"
                class="w-full sm:w-auto px-8 py-4 bg-gradient-to-r from-red-600 to-red-700 hover:from-red-500 hover:to-red-600 text-white font-bold rounded-xl text-sm sm:text-base transition-all shadow-[0_10px_30px_rgba(220,38,38,0.35)] hover:shadow-[0_14px_35px_rgba(220,38,38,0.5)] flex items-center justify-center gap-2.5 font-orbitron tracking-wide"
            >
                <i class="fas fa-paper-plane text-xs"></i>
                <span>Join KrossKhana Community</span>
            </button>
        </div>
    </form>
</div>

<script>
(function() {
    const form = document.getElementById(<?php echo json_encode($formId); ?>);
    const messageDiv = document.getElementById(<?php echo json_encode($messageId); ?>);
    if (!form || !messageDiv || form.dataset.kkBound === '1') return;
    form.dataset.kkBound = '1';

    const otherInterestToggle = form.querySelector('.kk-other-interest-toggle');
    const otherInterestWrap = form.querySelector('[data-other-interest-wrap]');
    const otherInterestInput = otherInterestWrap ? otherInterestWrap.querySelector('input') : null;

    if (otherInterestToggle && otherInterestWrap) {
        otherInterestToggle.addEventListener('change', function() {
            otherInterestWrap.classList.toggle('hidden', !this.checked);
            if (!this.checked && otherInterestInput) otherInterestInput.value = '';
        });
    }

    const locationRadios = form.querySelectorAll('.kk-location-radio');
    const otherLocationWrap = form.querySelector('[data-other-location-wrap]');
    const otherLocationInput = otherLocationWrap ? otherLocationWrap.querySelector('input') : null;
    const clearLocationBtn = form.querySelector('[data-clear-location]');

    function syncLocationUI() {
        const checked = form.querySelector('.kk-location-radio:checked');
        if (clearLocationBtn) {
            clearLocationBtn.classList.toggle('hidden', !checked);
        }
        if (otherLocationWrap) {
            const isOther = checked && checked.value === 'Other';
            otherLocationWrap.classList.toggle('hidden', !isOther);
            if (!isOther && otherLocationInput) otherLocationInput.value = '';
        }
    }

    locationRadios.forEach(radio => radio.addEventListener('change', syncLocationUI));
    if (clearLocationBtn) {
        clearLocationBtn.addEventListener('click', function() {
            locationRadios.forEach(r => { r.checked = false; });
            syncLocationUI();
        });
    }

    function showFormMessage(type, text) {
        const box = document.createElement('div');
        const icon = document.createElement('i');
        const span = document.createElement('span');
        if (type === 'success') {
            box.className = 'p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 flex items-start gap-2.5';
            icon.className = 'fas fa-check-circle mt-0.5 shrink-0';
        } else {
            box.className = 'p-4 rounded-xl bg-red-500/15 border border-red-500/30 text-red-300 flex items-start gap-2.5';
            icon.className = 'fas fa-exclamation-circle mt-0.5 shrink-0';
        }
        span.textContent = text;
        box.appendChild(icon);
        box.appendChild(span);
        messageDiv.innerHTML = '';
        messageDiv.appendChild(box);
        messageDiv.classList.remove('hidden');
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const nameVal = (form.querySelector('[name="name"]')?.value || '').trim();
        const emailVal = (form.querySelector('[name="email"]')?.value || '').trim();
        const whatsappVal = (form.querySelector('[name="whatsapp_number"]')?.value || '').trim();
        const checkedInterests = form.querySelectorAll('input[name="event_interests[]"]:checked');
        const checkedInvolvement = form.querySelector('input[name="involvement_level"]:checked');
        const keepInTouch = form.querySelector('input[name="keep_in_touch_consent"]');
        const privacyConsent = form.querySelector('input[name="privacy_consent"]');

        if (!nameVal) {
            showFormMessage('error', 'Please enter your full name.');
            form.querySelector('[name="name"]')?.focus();
            return;
        }
        if (!emailVal || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
            showFormMessage('error', 'Please enter a valid email address.');
            form.querySelector('[name="email"]')?.focus();
            return;
        }
        const whatsappDigits = whatsappVal.replace(/\D+/g, '');
        if (!whatsappVal || whatsappDigits.length < 7) {
            showFormMessage('error', 'Please enter a valid WhatsApp number with country code (e.g. +234 803 000 0000).');
            form.querySelector('[name="whatsapp_number"]')?.focus();
            return;
        }
        if (checkedInterests.length === 0) {
            showFormMessage('error', 'Please select at least one motorsport or car-culture event you enjoy.');
            return;
        }
        if (!checkedInvolvement) {
            showFormMessage('error', 'Please select how involved you want to be.');
            return;
        }
        if (!keepInTouch || !keepInTouch.checked) {
            showFormMessage('error', 'Please confirm that KrossKhana can contact you by WhatsApp and email.');
            keepInTouch?.focus();
            return;
        }
        if (!privacyConsent || !privacyConsent.checked) {
            showFormMessage('error', 'Please agree to the Privacy Policy to submit the form.');
            privacyConsent?.focus();
            return;
        }

        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalHTML = submitBtn.innerHTML;

        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Submitting...</span>';
        submitBtn.disabled = true;
        messageDiv.classList.add('hidden');

        fetch('forms/process-newsletter.php', {
            method: 'POST',
            body: formData
        })
        .then(async response => {
            const rawText = await response.text();
            let data = null;
            try {
                data = JSON.parse(rawText);
            } catch (parseErr) {
                throw new Error('Unexpected server response (' + response.status + ').');
            }
            return data;
        })
        .then(data => {
            if (data && data.status === 'success') {
                showFormMessage('success', data.message || 'Successfully subscribed!');
                form.reset();
                if (otherInterestWrap) otherInterestWrap.classList.add('hidden');
                syncLocationUI();
            } else {
                showFormMessage('error', (data && data.message) || 'Please check your details and try again.');
            }
        })
        .catch(err => {
            showFormMessage('error', (err && err.message) ? err.message + ' Please try again.' : 'An error occurred while submitting. Please try again.');
        })
        .finally(() => {
            submitBtn.innerHTML = originalHTML;
            submitBtn.disabled = false;
        });
    });
})();
</script>
