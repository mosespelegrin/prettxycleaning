// document.addEventListener("DOMContentLoaded", function () {
//   // Footer year
//   const yearEl = document.getElementById("year");
//   if (yearEl) yearEl.textContent = new Date().getFullYear();

//   // Mobile menu
//   const mobileBtn = document.getElementById("mobileMenuBtn");
//   if (mobileBtn) {
//     mobileBtn.addEventListener("click", () => {
//       const nav = document.querySelector(".main-nav ul");
//       if (nav) nav.classList.toggle("open");
//     });
//   }

//   // Smooth scroll
//   document.querySelectorAll('a[href^="#"]').forEach((a) => {
//     a.addEventListener("click", function (e) {
//       const href = this.getAttribute("href");
//       if (href === "#" || href === "") return;
//       const target = document.getElementById(href.slice(1));
//       if (target) {
//         e.preventDefault();
//         target.scrollIntoView({ behavior: "smooth", block: "start" });
//       }
//     });
//   });

//   // FAQ toggle single open
//   document.querySelectorAll("details").forEach((d) => {
//     d.addEventListener("toggle", () => {
//       if (d.open) {
//         document.querySelectorAll("details").forEach((other) => {
//           if (other !== d) other.open = false;
//         });
//       }
//     });
//   });

//   // Booking form 
//   const bookingForm = document.getElementById("bookingForm");
//   if (bookingForm) {
//     bookingForm.addEventListener("submit", (e) => {
//       e.preventDefault();
//       const data = {
//         fullname: bookingForm.fullname.value.trim(),
//         email: bookingForm.email.value.trim(),
//         phone: bookingForm.phone.value.trim(),
//         serviceType: bookingForm.serviceType.value,
//         message: bookingForm.message.value.trim(),
//       };
//       if (!data.fullname || !data.email) {
//         alert("Please fill name & email.");
//         return;
//       }
//       console.log("Booking demo:", data);
//       alert("Thank you — your estimate request was received (demo).");
//       bookingForm.reset();
//     });
//   }
// });
