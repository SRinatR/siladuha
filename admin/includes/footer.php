<!-- Toast уведомление -->
<div id="toast" style="
  display: none;
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  background: #4BB543;
  color: white;
  padding: 16px 28px;
  border-radius: 12px;
  font-size: 18px;
  font-weight: 600;
  box-shadow: 0 8px 24px rgba(0,0,0,0.2);
  z-index: 9999;
  opacity: 0;
  transition: opacity 0.3s ease;
">✅ Команда успешно удалена</div>

<script>
function showToast(message) {
  const toast = document.getElementById("toast");
  toast.textContent = message;
  toast.style.display = "block";
  requestAnimationFrame(() => toast.style.opacity = 1);

  setTimeout(() => {
    toast.style.opacity = 0;
    setTimeout(() => {
      toast.style.display = "none";
    }, 300);
  }, 4000);
}

function showTab(tab) {
  document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
  document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
  document.getElementById('tab-' + tab).classList.add('active');
  document.getElementById('btn-' + tab).classList.add('active');
}

function filterParticipants() {
  const search = document.getElementById("searchInput")?.value.toLowerCase() || '';
  const selectedTeam = document.getElementById("teamFilter")?.value.toLowerCase() || '';
  const rows = document.querySelectorAll("#tab-participants table tbody tr");

  rows.forEach(row => {
    const text = row.innerText.toLowerCase();
    const teamCell = row.querySelectorAll("td")[3]?.textContent.toLowerCase() || '';
    const matchesSearch = text.includes(search);
    const matchesTeam = !selectedTeam || teamCell.includes(selectedTeam);
    row.style.display = (matchesSearch && matchesTeam) ? "" : "none";
  });
}

document.addEventListener('DOMContentLoaded', () => {
  showTab('teams');

  document.getElementById("searchInput")?.addEventListener("input", filterParticipants);
  document.getElementById("teamFilter")?.addEventListener("change", filterParticipants);

  document.querySelectorAll('.editable-field').forEach(block => {
    const btn = block.querySelector('.edit-btn');
    const staticView = block.querySelector('.static-view');
    const editForm = block.querySelector('.edit-view');
    btn?.addEventListener('click', () => {
      staticView.style.display = 'none';
      editForm.style.display = 'block';
    });
  });

  document.querySelectorAll('.delete-team-form').forEach(form => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      if (!confirm('Удалить команду?')) return;

      const formData = new FormData(form);
      const response = await fetch(form.action, {
        method: 'POST',
        body: formData
      });

      if (response.ok) {
        const data = await response.json();
        if (data.success) {
          form.closest('tr').remove();
          showToast("✅ Команда успешно удалена");
        }
      } else {
        alert('Ошибка при удалении команды');
      }
    });
  });
});
</script>
</body>
</html>
