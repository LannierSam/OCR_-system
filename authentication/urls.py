from django.urls import path
from . import views

app_name = 'authentication'

urlpatterns = [
    path('login/', views.login_view, name='login'),
    path('signup/', views.signup_view, name='signup'),
    path('verify/<int:user_id>/', views.verify_email_view, name='verify_email'),
    path('resend/<int:user_id>/', views.resend_code_view, name='resend_code'),
    path('logout/', views.logout_view, name='logout'),
]