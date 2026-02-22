from django.urls import path
from . import views

app_name = 'student'

urlpatterns = [
    path('dashboard/', views.dashboard, name='dashboard'),
    path('browse/', views.browse_apartments, name='browse_apartments'),
    path('property/<int:property_id>/', views.view_property, name='view_property'),
    path('property/<int:property_id>/apply/', views.apply_for_property, name='apply_for_property'),
    path('applications/', views.my_applications, name='my_applications'),
    path('roommates/', views.roommate_search, name='roommate_search'),
    path('maintenance/', views.maintenance_request, name='maintenance_request'),
]