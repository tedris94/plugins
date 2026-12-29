# WhatsApp Integration for Educare Results Emailer

## Overview

The WhatsApp integration feature allows you to send student results directly to parents via WhatsApp with PDF attachments. This feature uses the WhatsApp Business API to deliver messages and documents.

## Features

- **Single WhatsApp Message**: Send results to individual parents
- **Bulk WhatsApp Messages**: Send results to multiple parents at once
- **PDF Attachments**: Automatically attach student result PDFs
- **Customizable Templates**: Create personalized message templates
- **Connection Testing**: Test your WhatsApp Business API connection
- **Role-based Access**: Control who can use WhatsApp features

## Setup Instructions

### 1. WhatsApp Business API Setup

1. **Create a Meta Developer Account**:
   - Go to [Meta for Developers](https://developers.facebook.com/)
   - Create a new app or use an existing one
   - Add the WhatsApp Business API product to your app

2. **Configure WhatsApp Business API**:
   - Set up your business profile
   - Add a phone number to your WhatsApp Business account
   - Get your Access Token and Phone Number ID

3. **Get Required Credentials**:
   - **Access Token**: Found in your app's WhatsApp Business API settings
   - **Phone Number ID**: The ID of your WhatsApp Business phone number
   - **Business Account ID**: Your WhatsApp Business Account ID (optional)

### 2. Plugin Configuration

1. **Enable WhatsApp Integration**:
   - Go to Educare → Send Results Email
   - Scroll to the "WhatsApp Integration" section
   - Check "Enable WhatsApp"

2. **Enter API Credentials**:
   - **Access Token**: Paste your WhatsApp Business API access token
   - **Phone Number ID**: Enter your phone number ID
   - **Business Account ID**: Enter your business account ID (optional)

3. **Test Connection**:
   - Click "Test Connection" to verify your settings
   - You should see a success message with your phone number details

4. **Customize Message Template**:
   - Edit the message template to personalize your messages
   - Available placeholders:
     - `{student_name}` - Student's name
     - `{class}` - Student's class
     - `{year}` - Academic year
     - `{exam}` - Exam name
     - `{school_name}` - School name
     - `{date}` - Current date

## Usage

### Sending Single WhatsApp Message

1. **Select Student**:
   - Choose a student from the dropdown list
   - The parent's WhatsApp number will auto-populate if available

2. **Enter WhatsApp Number**:
   - If not auto-populated, manually enter the parent's WhatsApp number
   - Use international format (e.g., +2348012345678)

3. **Send Message**:
   - Click "Send WhatsApp Message"
   - The system will generate a PDF and send it via WhatsApp

### Sending Bulk WhatsApp Messages

1. **Select Criteria**:
   - Choose Class, Year, and Exam
   - Optionally select a Group

2. **Load Students**:
   - Click "Load Students" to see available students
   - Review the list and check/uncheck students as needed

3. **Send Messages**:
   - Click "Send Bulk WhatsApp Messages"
   - The system will process each student and send individual messages

## Message Templates

### Default Template
```
Dear Parent,

Your child {student_name} has received their {exam} results for {class} ({year}).

Please find the detailed result report attached.

Best regards,
{school_name}
```

### Customizing Templates
You can customize the message template in the WhatsApp settings section. The template supports:
- Plain text formatting
- Placeholder variables
- Multiple lines

## Parent WhatsApp Number Storage

The system looks for parent WhatsApp numbers in the following student detail fields:
- `whatsapp`
- `whatsapp_number`
- `parent_whatsapp`
- `phone`
- `mobile`
- `contact`

To store parent WhatsApp numbers:
1. Go to Educare → All Students
2. Edit a student's details
3. Add the WhatsApp number in any of the above fields
4. Save the student record

## Access Control

WhatsApp functionality is controlled by the same role permissions as email features:
- **Super Administrators**: Full access
- **Full Access Roles**: Can use all WhatsApp features
- **View-Only Roles**: Cannot access WhatsApp features

## Troubleshooting

### Common Issues

1. **"WhatsApp connection failed"**:
   - Verify your Access Token and Phone Number ID
   - Ensure your WhatsApp Business API is properly configured
   - Check that your phone number is verified

2. **"No WhatsApp number found"**:
   - Add parent WhatsApp numbers to student details
   - Use international format (+country code)
   - Check the field names in student details

3. **"Failed to send WhatsApp message"**:
   - Verify the recipient's phone number format
   - Ensure the recipient has opted in to receive messages
   - Check your WhatsApp Business API quota

4. **PDF not attached**:
   - Generate PDFs first using the PDF Generation section
   - Ensure PDF files exist in the uploads directory
   - Check file permissions

### Error Messages

- **"Access denied"**: User doesn't have permission to use WhatsApp features
- **"Invalid student ID"**: Selected student doesn't exist
- **"WhatsApp not configured"**: API credentials not set up
- **"Rate limit exceeded"**: Too many messages sent in a short time

## API Limits

WhatsApp Business API has the following limits:
- **Message Rate**: 1000 messages per second per phone number
- **Template Messages**: Must use pre-approved templates for initial messages
- **File Size**: PDF attachments limited to 16MB
- **Message Length**: Text messages limited to 4096 characters

## Support

For technical support with WhatsApp integration:
- Check the error logs in WordPress admin
- Verify your WhatsApp Business API configuration
- Contact your system administrator for role permissions
- Review the WhatsApp Business API documentation

## Security Notes

- Access tokens are stored securely in WordPress options
- All API communications use HTTPS
- User permissions are enforced at multiple levels
- WhatsApp numbers are validated before sending

## Updates

This integration is designed to work with:
- WhatsApp Business API v18.0
- WordPress 5.0+
- PHP 7.2+
- Educare plugin (required)

For updates and new features, check the plugin changelog and documentation. 