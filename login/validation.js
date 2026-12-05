/**
 * Client-side form validation for the registration form.
 * Returns true to submit the form, or false to stop submission.
 */
function validateForm(event) {
    // 1. Get the values from the form inputs and error spans
    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const numberInput = document.getElementById('number');
    
    const inputs = [usernameInput, emailInput, passwordInput, numberInput];

    // Clear previous errors
    inputs.forEach(input => {
        input.classList.remove('error');
        document.getElementById(input.id + '-error').textContent = '';
    });
    
    const username = usernameInput.value.trim();
    const email = emailInput.value.trim();
    const password = passwordInput.value;
    const number = numberInput.value.trim();

    // A flag to track validation status
    let isValid = true; 

    // Helper function to set error
    function setError(inputElement, message) {
        inputElement.classList.add('error');
        document.getElementById(inputElement.id + '-error').textContent = message;
        isValid = false;
    }

    // --- 2. Validation Checks ---
    
    // a) Check Username Length
    if (username.length < 3) {
        setError(usernameInput, "Username must be at least 3 characters long.");
    }
    
    // b) Check Password Strength (e.g., minimum 6 characters)
    if (password.length < 6) {
        setError(passwordInput, "Password must be at least 6 characters long.");
    }

    // c) Basic Email Format Check (using a Regular Expression)
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/; 
    if (!emailPattern.test(email)) {
        setError(emailInput, "Please enter a valid email address (e.g., user@domain.com).");
    }
    
    // d) Phone Number Check (e.g., simple check for only digits)
    const numberPattern = /^\d+$/; // Only digits
    if (!numberPattern.test(number)) {
        setError(numberInput, "Phone Number must contain only digits (no spaces or dashes).");
    }

    // --- 3. Final Result ---

    if (isValid) {
        console.log("Form is valid. Submitting to server for PHP validation.");
        return true; // Allow the form to submit
    } else {
        event.preventDefault(); // Stop the form from submitting
        return false; 
    }
}