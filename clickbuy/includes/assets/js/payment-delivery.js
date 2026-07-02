document.addEventListener('DOMContentLoaded', () => {
  const proofInput = document.getElementById('proof-file');
  const previewBox = document.getElementById('proof-preview');
  const paymentSelect = document.getElementById('payment-method');

  if (proofInput && previewBox) {
    proofInput.addEventListener('change', () => {
      previewBox.innerHTML = '';
      const file = proofInput.files[0];
      if (!file) return;

      if (file.type.startsWith('image/')) {
        const img = document.createElement('img');
        img.style.maxWidth = '220px';
        img.alt = 'Proof preview';

        const reader = new FileReader();
        reader.onload = e => img.src = e.target.result;
        reader.readAsDataURL(file);
        previewBox.appendChild(img);
      } else {
        previewBox.textContent = file.name;
      }
    });
  }

  if (paymentSelect && proofInput) {
    const toggleProof = () => {
      const isEft = paymentSelect.value === 'eft';
      proofInput.required = isEft;
      proofInput.closest('label')?.classList.toggle('hidden', !isEft);
    };

    paymentSelect.addEventListener('change', toggleProof);
    toggleProof();
  }

  document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', e => {
      const msg = form.getAttribute('data-confirm') || 'Are you sure?';
      if (!confirm(msg)) e.preventDefault();
    });
  });
});