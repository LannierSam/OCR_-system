from django.shortcuts import render, get_object_or_404, redirect
from django.contrib.auth.decorators import login_required
from django.contrib import messages
from django.db.models import Q
from landlord.models import Property
from .models import Application, RoommateProfile, Review

@login_required
def dashboard(request):
    if request.user.user_type != 'student':
        return redirect('landlord:dashboard')

    context = {
        'user': request.user,
    }
    return render(request, 'student/dashboard.html', context)

@login_required
def browse_apartments(request):
    if request.user.user_type != 'student':
        return redirect('landlord:dashboard')

    properties = Property.objects.filter(is_available=True)

    # Search functionality
    search_query = request.GET.get('search', '')
    if search_query:
        properties = properties.filter(
            Q(title__icontains=search_query) |
            Q(address__icontains=search_query) |
            Q(city__icontains=search_query)
        )

    # Filters
    min_price = request.GET.get('min_price')
    max_price = request.GET.get('max_price')
    bedrooms = request.GET.get('bedrooms')

    if min_price:
        properties = properties.filter(monthly_rent__gte=min_price)
    if max_price:
        properties = properties.filter(monthly_rent__lte=max_price)
    if bedrooms:
        properties = properties.filter(bedrooms=bedrooms)

    context = {
        'properties': properties,
        'search_query': search_query,
        'min_price': min_price,
        'max_price': max_price,
        'bedrooms': bedrooms,
    }
    return render(request, 'student/browse_apartments.html', context)

@login_required
def view_property(request, property_id):
    if request.user.user_type != 'student':
        return redirect('landlord:dashboard')

    property_obj = get_object_or_404(Property, id=property_id)
    has_applied = Application.objects.filter(student=request.user, property=property_obj).exists()

    context = {
        'property': property_obj,
        'has_applied': has_applied,
    }
    return render(request, 'student/view_property.html', context)

@login_required
def apply_for_property(request, property_id):
    if request.user.user_type != 'student':
        return redirect('landlord:dashboard')

    property_obj = get_object_or_404(Property, id=property_id)

    if request.method == 'POST':
        message = request.POST.get('message', '')
        Application.objects.create(
            student=request.user,
            property=property_obj,
            message=message
        )
        messages.success(request, 'Application submitted successfully!')
        return redirect('student:view_property', property_id=property_id)

    return redirect('student:view_property', property_id=property_id)

@login_required
def my_applications(request):
    if request.user.user_type != 'student':
        return redirect('landlord:dashboard')

    applications = Application.objects.filter(student=request.user).select_related('property')

    context = {
        'applications': applications,
    }
    return render(request, 'student/my_applications.html', context)

@login_required
def roommate_search(request):
    if request.user.user_type != 'student':
        return redirect('landlord:dashboard')

    roommate_profiles = RoommateProfile.objects.filter(is_looking=True).exclude(student=request.user)

    context = {
        'roommate_profiles': roommate_profiles,
    }
    return render(request, 'student/roommate_search.html', context)

@login_required
def maintenance_request(request):
    if request.user.user_type != 'student':
        return redirect('landlord:dashboard')

    if request.method == 'POST':
        # This would be implemented when we have the maintenance model
        messages.success(request, 'Maintenance request submitted!')
        return redirect('student:dashboard')

    return render(request, 'student/maintenance_request.html')
