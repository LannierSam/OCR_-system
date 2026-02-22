from django.shortcuts import render, redirect, get_object_or_404
from django.contrib.auth.decorators import login_required
from django.contrib import messages
from django.db.models import Count, Sum
from .models import Property, MaintenanceRequest
from student.models import Application

@login_required
def dashboard(request):
    if request.user.user_type != 'landlord':
        return redirect('student:dashboard')

    # Stats calculations
    total_properties = Property.objects.filter(landlord=request.user).count()
    total_applications = Application.objects.filter(property__landlord=request.user).count()
    potential_revenue = Property.objects.filter(landlord=request.user, is_available=True).aggregate(
        total=Sum('monthly_rent')
    )['total'] or 0

    properties = Property.objects.filter(landlord=request.user)[:5]  # Recent properties

    context = {
        'user': request.user,
        'total_properties': total_properties,
        'total_applications': total_applications,
        'potential_revenue': potential_revenue,
        'properties': properties,
    }
    return render(request, 'landlord/dashboard.html', context)

@login_required
def my_properties(request):
    if request.user.user_type != 'landlord':
        return redirect('student:dashboard')

    properties = Property.objects.filter(landlord=request.user)

    context = {
        'properties': properties,
    }
    return render(request, 'landlord/my_properties.html', context)

@login_required
def applications(request):
    if request.user.user_type != 'landlord':
        return redirect('student:dashboard')

    applications = Application.objects.filter(property__landlord=request.user).select_related('student', 'property')

    context = {
        'applications': applications,
    }
    return render(request, 'landlord/applications.html', context)

@login_required
def maintenance_requests(request):
    if request.user.user_type != 'landlord':
        return redirect('student:dashboard')

    maintenance_requests = MaintenanceRequest.objects.filter(property__landlord=request.user).select_related('property', 'student')

    context = {
        'maintenance_requests': maintenance_requests,
    }
    return render(request, 'landlord/maintenance_requests.html', context)

@login_required
def add_property(request):
    if request.user.user_type != 'landlord':
        return redirect('student:dashboard')

    if request.method == 'POST':
        title = request.POST.get('title')
        address = request.POST.get('address')
        city = request.POST.get('city')
        state = request.POST.get('state')
        zip_code = request.POST.get('zip_code')
        description = request.POST.get('description')
        bedrooms = request.POST.get('bedrooms')
        bathrooms = request.POST.get('bathrooms')
        size_sqft = request.POST.get('size_sqft')
        monthly_rent = request.POST.get('monthly_rent')
        availability_date = request.POST.get('availability_date')

        Property.objects.create(
            landlord=request.user,
            title=title,
            address=address,
            city=city,
            state=state,
            zip_code=zip_code,
            description=description,
            bedrooms=bedrooms,
            bathrooms=bathrooms,
            size_sqft=size_sqft,
            monthly_rent=monthly_rent,
            availability_date=availability_date,
        )

        messages.success(request, 'Property added successfully!')
        return redirect('landlord:my_properties')

    return render(request, 'landlord/add_property.html')
