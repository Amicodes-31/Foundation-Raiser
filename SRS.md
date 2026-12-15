
# Foundation Raiser
# SOFTWARE REQUIREMENTS SPECIFICATION
## Version 1.0

## 1. Introduction

Foundation Raiser is an online Christian youth community platform for young people aged 13–19.

The platform will provide a safe digital environment for faith development, friendship, learning, mentorship and personal growth.

## 2. System Users

### 2.1 Visitors
Visitors can:
- View the homepage.
- Learn about the community.
- Explore programs and resources.
- Read about mentorship.
- Register as members.
- Access the login page.

### 2.2 Members
Approved members can:
- Log in securely.
- View and update their profiles.
- Access learning resources.
- Explore available programs.
- Apply for mentorship.
- View their assigned mentorship group.
- Receive announcements.
- Participate in approved supervised activities.

### 2.3 Mentors
Approved mentors can:
- Access their mentor dashboard.
- View their assigned group.
- View their assigned mentees.
- Publish group announcements.
- Share learning materials.
- View scheduled group activities.
- Report safeguarding concerns.

### 2.4 Administrators
Administrators can:
- Review membership applications.
- Approve or reject registrations.
- Manage members and mentors.
- Create and manage mentorship groups.
- Manage programs and resources.
- Review mentorship applications.
- Monitor reports and moderate activities.
- Publish announcements.

## 3. Functional Requirements

### 3.1 Registration
- Users can register with the required information.
- Passwords must be securely hashed.
- Registration must support appropriate guardian consent for minors.
- Administrators must approve membership before full member access.

### 3.2 Authentication
- Users can log in and log out.
- Access must be restricted according to user roles.
- Users can request a password reset through their registered email.
- Reset links must expire and work only once.

### 3.3 Mentorship Management
- Members can express interest in mentorship.
- Administrators determine suitable age placement and other individual circumstances.
- The system automatically assigns eligible mentees to available appropriate groups.
- Each group has one assigned mentor and a default maximum of five mentees.
- Administrators can adjust group capacity and assignments.
- Members are placed on a waiting list when no suitable group has space.

### 3.4 Learning and Programs
- Administrators can publish and manage resources.
- Members can access approved learning materials.
- Administrators can publish programs.
- Members can express interest or enroll in available programs.

### 3.5 Group Activities
- Mentors can publish announcements.
- Members can view their assigned group's announcements.
- Group activities must be supervised and moderated.
- Reporting mechanisms must be available.

## 4. Non-Functional Requirements

### Security
- Use secure password hashing.
- Use prepared database statements.
- Validate user input.
- Protect forms against CSRF attacks.
- Enforce server-side role permissions.
- Use HTTPS in production.

### Performance
- Optimize database queries.
- Compress and optimize images.
- Support responsive page loading.
- Test performance under concurrent usage.

### Usability
- The interface must be easy to understand.
- The design must work on phones, tablets and computers.
- Navigation must be clear and consistent.

### Accessibility
- Use readable text and sufficient colour contrast.
- Provide labels for form fields.
- Support keyboard navigation.

## 5. Brand and Design Requirements

Primary colour: Forest Green #203A31
Main background: White #FFFFFF
Secondary background: Warm Cream #F5F3ED
Accent: Soft Gold #D7C69B
Supporting colour: Sage Green #E7EFE6

The interface must feel warm, youthful, welcoming and trustworthy.

## 6. Deployment Requirements

- The website must be accessible through a public domain or hosting URL.
- Production hosting must support PHP and MySQL.
- HTTPS must be enabled.
- The promotional flyer QR code must direct visitors to the deployed website.
- Database backups must be configured.

## 7. Project Scope

This specification describes the first Minimum Viable Product (MVP).

Advanced features such as real-time messaging, mobile applications and advanced analytics are reserved for future versions.
