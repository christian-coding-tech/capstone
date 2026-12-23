const calendarDisclosure = document.querySelector('.landing-events-disclosure');
if (calendarDisclosure) {
    calendarDisclosure.open = !window.matchMedia('(max-width: 760px)').matches;
}
