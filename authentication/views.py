from django.shortcuts import render, redirect
from django.contrib.auth import login, authenticate, logout
from django.contrib import messages
from django.core.mail import send_mail
from django.conf import settings
from .models import CustomUser
import random
import string

def generate_verification_code():
    return ''.join(random.choices(string.digits, k=6))

def login_view(request):
    if request.method == 'POST':
        email = request.POST.get('email')
        password = request.POST.get('password')
        user = authenticate(request, username=email, password=password)
        if user is not None:
            if user.email_verified:
                login(request, user)
                if user.user_type == 'student':
                    return redirect('student:dashboard')
                else:
                    return redirect('landlord:dashboard')
            else:
                messages.error(request, 'Please verify your email first.')
        else:
            messages.error(request, 'Invalid credentials.')
    return render(request, 'authentication/login.html')

def signup_view(request):
    if request.method == 'POST':
        email = request.POST.get('email')
        password = request.POST.get('password')
        user_type = request.POST.get('user_type')
        first_name = request.POST.get('first_name')
        last_name = request.POST.get('last_name')

        if CustomUser.objects.filter(email=email).exists():
            messages.error(request, 'Email already exists.')
        else:
            user = CustomUser.objects.create_user(
                username=email,
                email=email,
                password=password,
                first_name=first_name,
                last_name=last_name,
                user_type=user_type
            )
            verification_code = generate_verification_code()
            user.verification_code = verification_code
            user.save()

            # Send verification email (mock for now)
            print(f"Verification code for {email}: {verification_code}")

            messages.success(request, 'Account created. Please check your email for verification code.')
            return redirect('authentication:verify_email', user_id=user.id)

    return render(request, 'authentication/signup.html')

def verify_email_view(request, user_id):
    user = CustomUser.objects.get(id=user_id)
    if request.method == 'POST':
        code = request.POST.get('code')
        if user.verification_code == code:
            user.email_verified = True
            user.verification_code = ''
            user.save()
            messages.success(request, 'Email verified successfully. You can now log in.')
            return redirect('authentication:login')
        else:
            messages.error(request, 'Invalid verification code.')
    return render(request, 'authentication/verify_email.html', {'user': user})

def resend_code_view(request, user_id):
    user = CustomUser.objects.get(id=user_id)
    verification_code = generate_verification_code()
    user.verification_code = verification_code
    user.save()
    # Send verification email (mock for now)
    print(f"New verification code for {user.email}: {verification_code}")
    messages.success(request, 'Verification code sent.')
    return redirect('authentication:verify_email', user_id=user.id)

def logout_view(request):
    logout(request)
    return redirect('landing:landing')
