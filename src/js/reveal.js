import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);
window.gsap = gsap;

// Hiệu ứng hiện dần khi cuộn cho các phần tử .gsap-reveal
document.querySelectorAll('.gsap-reveal').forEach((element) => {
  const delay = element.dataset.delay || 0;
  const direction = element.dataset.direction || 'up';

  const fromVars = {
    opacity: 0,
    duration: 1,
    delay: parseFloat(delay),
    ease: 'power3.out',
    scrollTrigger: {
      trigger: element,
      start: 'top 85%',
      toggleActions: 'play none none none',
    },
  };

  if (direction === 'up') fromVars.y = 40;
  else if (direction === 'down') fromVars.y = -40;
  else if (direction === 'left') fromVars.x = 40;
  else if (direction === 'right') fromVars.x = -40;

  gsap.from(element, fromVars);
});
