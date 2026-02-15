document.addEventListener("DOMContentLoaded", () => {
  console.log("✅ team.js загружен");

  const wrapper = document.getElementById("participants-wrapper");
  const addBtn = document.getElementById("add-participant");

  if (!wrapper || !addBtn) return;

  let participantCount = 0;
  const maxParticipants = 5;

  function createParticipantBlock(index) {
    const block = document.createElement("div");
    block.classList.add("participant-block", "form-section", "border-t", "pt-4", "mt-4");
    block.setAttribute("data-index", index);

    block.innerHTML = `
      <div class="participant-header" style="display: flex; justify-content: space-between; align-items: center;">
        <h4>Участник ${index + 1}</h4>
        <button type="button" class="remove-btn" title="Удалить" style="background: none; border: none; cursor: pointer;">
          <i class="fas fa-trash-alt" style="color: #f44336; font-size: 18px;"></i>
        </button>
      </div>

      <div class="inputfield">
        <label>Фамилия</label>
        <input type="text" name="participants[${index}][lastname]" class="input" required />
      </div>
      <div class="inputfield">
        <label>Имя</label>
        <input type="text" name="participants[${index}][firstname]" class="input" required />
      </div>
      <div class="inputfield">
        <label>Отчество</label>
        <input type="text" name="participants[${index}][middlename]" class="input" />
      </div>
      <div class="inputfield">
        <label>Telegram (с @)</label>
        <input type="text" name="participants[${index}][telegram]" class="input" placeholder="@username" required />
      </div>
    `;

    block.querySelector(".remove-btn").addEventListener("click", () => {
      block.remove();
      updateIndexes();
    });

    return block;
  }

  function updateIndexes() {
    const blocks = wrapper.querySelectorAll(".participant-block");
    participantCount = blocks.length;
    blocks.forEach((block, newIndex) => {
      block.setAttribute("data-index", newIndex);
      block.querySelector("h4").textContent = `Участник ${newIndex + 1}`;
      const inputs = block.querySelectorAll("input");
      const fields = ["lastname", "firstname", "middlename", "telegram"];
      inputs.forEach((input, i) => {
        input.name = `participants[${newIndex}][${fields[i]}]`;
      });
    });

    addBtn.style.display = participantCount >= maxParticipants ? "none" : "inline-block";
  }

  function addParticipant() {
    if (participantCount >= maxParticipants) return;
    const block = createParticipantBlock(participantCount);
    wrapper.appendChild(block);
    participantCount++;
  }

  addBtn.addEventListener("click", addParticipant);
});
