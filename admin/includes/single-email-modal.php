<!-- Send Single Email Modal -->
<div id="single-email-modal" class="fixed inset-0 bg-gray-900 bg-opacity-60 backdrop-blur-sm overflow-y-auto h-full w-full z-50 hidden">
    <div class="relative top-10 mx-auto p-6 border border-gray-200 w-11/12 md:w-2/3 lg:w-1/2 shadow-2xl rounded-2xl bg-white my-8">
        <div class="flex items-center justify-between mb-5 pb-3 border-b border-gray-200">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-lg bg-gradient-to-r from-gray-700 to-gray-900 flex items-center justify-center text-white">
                    <i class="fas fa-paper-plane text-sm"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-gray-900 font-orbitron">Send Single Email</h3>
                    <p class="text-xs text-gray-500">Send a branded email directly to any recipient</p>
                </div>
            </div>
            <button type="button" onclick="closeSingleEmailModal()" class="text-gray-400 hover:text-gray-700 p-1">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>

        <form id="single-email-form" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="single-email-to" class="block text-sm font-medium text-gray-700 mb-1">Recipient Email *</label>
                    <input type="email" id="single-email-to" name="email" required placeholder="recipient@example.com"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-600 focus:border-transparent text-gray-900">
                </div>
                <div>
                    <label for="single-email-name" class="block text-sm font-medium text-gray-700 mb-1">Recipient Name (Optional)</label>
                    <input type="text" id="single-email-name" name="recipient_name" placeholder="e.g. John"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-600 focus:border-transparent text-gray-900">
                </div>
            </div>

            <div>
                <label for="single-email-subject" class="block text-sm font-medium text-gray-700 mb-1">Email Subject *</label>
                <input type="text" id="single-email-subject" name="subject" required placeholder="e.g. Kojoauto Show '26 VIP Update"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-600 focus:border-transparent text-gray-900">
            </div>

            <div>
                <label for="single-email-content" class="block text-sm font-medium text-gray-700 mb-1">Message *</label>
                <textarea id="single-email-content" name="content" rows="7" required placeholder="Write your message here... (HTML or plain text supported)"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-600 focus:border-transparent text-gray-900 text-sm"></textarea>
                <p class="text-xs text-gray-400 mt-1">Tip: Use <code class="bg-gray-100 px-1 rounded text-gray-600">{{name}}</code> to personalize with the recipient's name.</p>
            </div>

            <div id="single-email-feedback" class="hidden text-sm rounded-lg p-3"></div>

            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                <button type="button" onclick="closeSingleEmailModal()" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition-colors text-sm font-medium">
                    Cancel
                </button>
                <button type="submit" id="single-email-submit-btn" class="px-5 py-2 bg-gradient-to-r from-gray-700 to-gray-900 hover:from-gray-800 hover:to-black text-white rounded-lg transition-all text-sm font-medium shadow-lg flex items-center gap-2">
                    <i class="fas fa-paper-plane"></i>
                    <span>Send Email</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openSingleEmailModal(prefillEmail = '', prefillName = '') {
    const modal = document.getElementById('single-email-modal');
    const toInput = document.getElementById('single-email-to');
    const nameInput = document.getElementById('single-email-name');
    const feedback = document.getElementById('single-email-feedback');
    if (!modal) return;
    if (toInput) toInput.value = prefillEmail || '';
    if (nameInput) nameInput.value = prefillName || '';
    if (feedback) {
        feedback.classList.add('hidden');
        feedback.textContent = '';
    }
    modal.classList.remove('hidden');
}

function closeSingleEmailModal() {
    const modal = document.getElementById('single-email-modal');
    if (modal) modal.classList.add('hidden');
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('single-email-form');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('single-email-submit-btn');
        const feedback = document.getElementById('single-email-feedback');
        const originalHTML = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Sending...</span>';
        feedback.classList.add('hidden');

        const payload = {
            action: 'send_single',
            email: document.getElementById('single-email-to').value.trim(),
            recipient_name: document.getElementById('single-email-name').value.trim(),
            subject: document.getElementById('single-email-subject').value.trim(),
            content: document.getElementById('single-email-content').value.trim()
        };

        fetch('api/campaigns.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                feedback.className = 'text-sm rounded-lg p-3 bg-green-50 border border-green-200 text-green-800';
                feedback.innerHTML = '<i class="fas fa-check-circle mr-1.5"></i>' + (data.message || 'Email sent!');
                feedback.classList.remove('hidden');
                if (typeof showSuccess === 'function') showSuccess(data.message || 'Email sent successfully');
                form.reset();
                setTimeout(() => closeSingleEmailModal(), 1200);
            } else {
                feedback.className = 'text-sm rounded-lg p-3 bg-red-50 border border-red-200 text-red-800';
                feedback.innerHTML = '<i class="fas fa-exclamation-circle mr-1.5"></i>' + (data.message || 'Failed to send email.');
                feedback.classList.remove('hidden');
            }
        })
        .catch(() => {
            feedback.className = 'text-sm rounded-lg p-3 bg-red-50 border border-red-200 text-red-800';
            feedback.innerHTML = '<i class="fas fa-exclamation-circle mr-1.5"></i>Network or server error while sending email.';
            feedback.classList.remove('hidden');
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = originalHTML;
        });
    });
});
</script>
