from django.urls import path
from . import views

app_name = 'landlord'

urlpatterns = [
    path('dashboard/', views.dashboard, name='dashboard'),
    path('properties/', views.my_properties, name='my_properties'),
    path('applications/', views.applications, name='applications'),
    path('maintenance/', views.maintenance_requests, name='maintenance_requests'),
    path('add-property/', views.add_property, name='add_property'),
]