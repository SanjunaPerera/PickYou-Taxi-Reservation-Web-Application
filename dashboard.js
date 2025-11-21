// Dashboard booking form
document.getElementById('dashboardBookingForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    
    const pickup = document.getElementById('dashPickup').value;
    const dropoff = document.getElementById('dashDropoff').value;
    const rideType = document.getElementById('dashRideType').value;
    
    if (pickup && dropoff && rideType) {
        alert(`Ride booked successfully!\n\nPickup: ${pickup}\nDrop-off: ${dropoff}\nRide Type: ${rideType}\n\nDriver will be assigned shortly.`);
        this.reset();
    }
});

// Sample data for recent rides
const recentRides = [
    {
        route: "Downtown to Airport",
        date: "Yesterday, 2:30 PM",
        amount: "$24.50",
        status: "completed"
    },
    {
        route: "Home to Office", 
        date: "Today, 8:15 AM",
        amount: "$18.75",
        status: "completed"
    }
];

// Initialize recent rides
function initializeRecentRides() {
    const container = document.querySelector('.recent-rides');
    if (container) {
        container.innerHTML = '';
        
        recentRides.forEach(ride => {
            const rideElement = document.createElement('div');
            rideElement.className = 'ride-item';
            rideElement.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">${ride.route}</h6>
                        <p class="mb-0 text-muted small">${ride.date}</p>
                    </div>
                    <span class="badge bg-success">${ride.status}</span>
                </div>
                <div class="d-flex justify-content-between mt-2">
                    <span>${ride.amount}</span>
                    <button class="btn btn-sm btn-outline-primary">Rate</button>
                </div>
            `;
            container.appendChild(rideElement);
        });
    }
}

// Initialize dashboard when loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeRecentRides();
    
    // Add click handlers for rating buttons
    document.querySelectorAll('.btn-outline-primary').forEach(button => {
        button.addEventListener('click', function() {
            const rideItem = this.closest('.ride-item');
            const route = rideItem.querySelector('h6').textContent;
            const rating = prompt(`Rate your ride for: ${route}\nEnter rating (1-5):`);
            if (rating && rating >= 1 && rating <= 5) {
                alert(`Thank you for your ${rating} star rating!`);
            }
        });
    });
    
    // Cancel ride functionality
    document.querySelector('.btn-outline-danger')?.addEventListener('click', function() {
        if (confirm('Are you sure you want to cancel this ride?')) {
            alert('Ride cancelled successfully.');
            // In a real app, you would update the UI and send cancellation to server
        }
    });
});