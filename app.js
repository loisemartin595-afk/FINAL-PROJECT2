// Enrollment form: show the student's age and pick the matching program.
const dob = document.getElementById('dob');
const program = document.getElementById('program');
const hint = document.getElementById('agehint');

if (dob && program && hint) {
  const MIN = 5, MAX = 17;
  dob.addEventListener('change', () => {
    const d = new Date(dob.value);
    if (isNaN(d)) return;
    const now = new Date();
    let age = now.getFullYear() - d.getFullYear();
    if (now < new Date(now.getFullYear(), d.getMonth(), d.getDate())) age--;

    hint.className = 'hint';
    if (age < MIN || age > MAX) {
      hint.textContent = `Age ${age}. Students must be ${MIN} to ${MAX}.`;
      hint.classList.add('bad');
      return;
    }
    hint.textContent = `Age ${age}. We picked the matching program.`;
    hint.classList.add('good');
    for (const o of program.options) {
      if (o.dataset.min && age >= +o.dataset.min && age <= +o.dataset.max) { program.value = o.value; break; }
    }
  });
}

// Fade sections in as they scroll into view.
const items = document.querySelectorAll('.reveal');
if ('IntersectionObserver' in window) {
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
  }, { threshold: 0.12 });
  items.forEach((el) => io.observe(el));
} else {
  items.forEach((el) => el.classList.add('in'));
}
