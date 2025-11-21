// Ride booking form
const rideBookingForm = document.getElementById('rideBookingForm');
const rideModal = document.getElementById('rideModal');
const confirmRide = document.getElementById('confirmRide');
const cancelRide = document.getElementById('cancelRide');

if (rideBookingForm) {
    rideBookingForm.addEventListener('submit', function (e) {
        e.preventDefault();
        
        // Get form values
        const pickup = document.getElementById('pickup').value;
        const dropoff = document.getElementById('dropoff').value;
        const rideType = document.getElementById('rideType').value;
        
        // Set modal values
        document.getElementById('modalPickup').textContent = pickup;
        document.getElementById('modalDropoff').textContent = dropoff;
        document.getElementById('modalRideType').textContent = rideType.charAt(0).toUpperCase() + rideType.slice(1);
        
        // Calculate random fare based on ride type
        let baseFare = 0;
        switch (rideType) {
            case 'economy':
                baseFare = 2.5;
                break;
            case 'comfort':
                baseFare = 3.5;
                break;
            case 'premium':
                baseFare = 5.0;
                break;
            case 'suv':
                baseFare = 4.5;
                break;
        }
        
        const distance = (Math.random() * 10 + 2).toFixed(1);
        const fare = (baseFare * distance).toFixed(2);
        const time = Math.round(distance * 3) + ' min';
        
        document.getElementById('modalDistance').textContent = distance + ' miles';
        document.getElementById('modalTime').textContent = time;
        document.getElementById('modalFare').textContent = '$' + fare;
        
        // Show modal
        rideModal.classList.add('show');
        document.body.style.overflow = 'hidden';
    });
}

// Confirm ride
if (confirmRide) {
    confirmRide.addEventListener('click', function () {
        alert('Your ride has been confirmed! A driver will be assigned shortly.');
        rideModal.classList.remove('show');
        document.body.style.overflow = 'auto';
        if (rideBookingForm) rideBookingForm.reset();
    });
}

// Cancel ride
if (cancelRide) {
    cancelRide.addEventListener('click', function () {
        rideModal.classList.remove('show');
        document.body.style.overflow = 'auto';
    });
}

// Close modal when clicking outside
window.addEventListener('click', function (e) {
    if (e.target === rideModal) {
        rideModal.classList.remove('show');
        document.body.style.overflow = 'auto';
    }
});