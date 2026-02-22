from django.db import models
from authentication.models import CustomUser
from landlord.models import Property

class Application(models.Model):
    STATUS_CHOICES = (
        ('pending', 'Pending'),
        ('approved', 'Approved'),
        ('rejected', 'Rejected'),
    )
    student = models.ForeignKey(CustomUser, on_delete=models.CASCADE, related_name='applications')
    property = models.ForeignKey(Property, on_delete=models.CASCADE, related_name='applications')
    message = models.TextField(blank=True)
    status = models.CharField(max_length=20, choices=STATUS_CHOICES, default='pending')
    applied_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        unique_together = ('student', 'property')

    def __str__(self):
        return f"{self.student.username} - {self.property.title}"

class RoommateProfile(models.Model):
    student = models.OneToOneField(CustomUser, on_delete=models.CASCADE, related_name='roommate_profile')
    bio = models.TextField(blank=True)
    budget_min = models.DecimalField(max_digits=8, decimal_places=2, blank=True, null=True)
    budget_max = models.DecimalField(max_digits=8, decimal_places=2, blank=True, null=True)
    preferred_location = models.CharField(max_length=200, blank=True)
    move_in_date = models.DateField(blank=True, null=True)
    is_looking = models.BooleanField(default=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    def __str__(self):
        return f"{self.student.username}'s roommate profile"

class Review(models.Model):
    student = models.ForeignKey(CustomUser, on_delete=models.CASCADE, related_name='reviews')
    property = models.ForeignKey(Property, on_delete=models.CASCADE, related_name='reviews')
    rating = models.IntegerField(choices=[(i, i) for i in range(1, 6)])
    comment = models.TextField(blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        unique_together = ('student', 'property')

    def __str__(self):
        return f"{self.student.username} - {self.property.title} ({self.rating}/5)"
