<?php

/**
 * SAMPLE ARCHIVE DATA — not real institutional records.
 *
 * This file exists so the similarity engine has something to score against on
 * first run. Every title below is written by hand for this project; none are
 * copied from an actual department archive.
 *
 * Note the deliberate clusters: several titles are near-duplicates of each
 * other (e.g. the four barangay-records entries). Real capstone archives look
 * exactly like this, and without them the duplicate-detection feature would
 * have nothing to demonstrate.
 *
 * The seeder assigns school years deterministically (2019-2025) and spreads
 * cluster members across different years, so the "this title already exists
 * from 2021" story is reproducible.
 */

return [

    'Information Management' => [
        // --- Cluster: barangay resident records ---
        'Barangay Resident Profiling and Certificate Issuance System',
        'Web-Based Barangay Information Management System with Certificate Generation',
        'Barangay Clearance and Residency Certificate Automation System',
        'Digitized Barangay Resident Registry with Document Request Tracking',

        // --- Cluster: sari-sari retail ---
        'Sari-Sari Store Inventory and Sales Monitoring System',
        'Web-Based Inventory Management System for Small Retail Stores',
        'Point-of-Sale and Stock Alert System for Sari-Sari Stores',
        'Mobile-Assisted Inventory Tracker for Neighborhood Retailers',

        // --- Cluster: clinic scheduling ---
        'Clinic Appointment Scheduling System for Barangay Health Centers',
        'Web-Based Patient Appointment and Queue Management System for Rural Health Units',
        'Teleconsultation Scheduling Platform for the Municipal Health Office',
        'Community Health Center Appointment and Records System',

        // --- Cluster: cooperative lending ---
        'Cooperative Loan Management and Amortization System',
        'Web-Based Microfinance Loan Tracking System for Credit Cooperatives',
        'Member Savings and Loan Ledger System for Transport Cooperatives',
        'Loan Application and Delinquency Monitoring System for Multi-Purpose Cooperatives',

        // --- Cluster: canteen ordering ---
        'Canteen Pre-Ordering and Queue Management System',
        'Online Food Ordering System for School Canteens',
        'Web-Based Meal Reservation and Inventory System for the University Canteen',
        'Food Stall Ordering and Sales Analytics System',

        // --- Cluster: thesis archive ---
        'Capstone Project Repository and Title Duplication Checker',
        'Web-Based Thesis Archiving System for College Departments',
        'Digital Repository for Undergraduate Research Papers with Full-Text Search',
        'Student Research Archive and Adviser Assignment System',

        // --- Cluster: disaster response ---
        'Disaster Evacuation Management and Household Registry System',
        'Barangay Flood Monitoring and Evacuation Alert System',
        'Web-Based Disaster Response Coordination System for Local Government Units',
        'Community-Based Early Warning and Evacuation Tracking System',

        // --- Cluster: tourism ---
        'Tourism Information and Booking System for Local Destinations',
        'Web-Based Tourist Spot Directory and Itinerary Planner',
        'Mobile Tour Guide Application for Heritage Sites',
        'Local Destination Reservation and Visitor Feedback System',

        // --- Education ---
        'Web-Based Enrollment and Sectioning System for a Private High School',
        'Student Grade Portal with Parent Access and Report Card Generation',
        'Faculty Performance Evaluation System Using Weighted Criteria',
        'Library Circulation and Book Reservation System with Barcode Scanning',
        'Classroom and Laboratory Room Scheduling System',
        'Scholarship Application and Eligibility Screening System',
        'Alumni Tracking and Engagement System for a College Department',
        'Student Violation and Discipline Case Management System',
        'Guidance Office Counseling Appointment and Case Notes System',
        'Learning Resource Materials Repository with Offline Access',
        'Examination Question Bank and Randomization System',
        'Student Organization Membership and Fee Collection System',
        'Research Grant Application and Monitoring System',
        'Practicum Placement and Hour Logging System',
        'Parent-Teacher Communication and Announcement Portal',

        // --- Health records ---
        'Barangay Health Worker Patient Visit Recording System',
        'Immunization Schedule Tracking for Children Under Five',
        'Dental Clinic Patient Records and Treatment History System',
        'Blood Donor Registry and Compatibility Matching System',
        'Pharmacy Inventory and Expiry Monitoring System',
        'Maternal Care Prenatal Visit Tracking System',
        'Tuberculosis Directly Observed Therapy Monitoring System',
        'Nutritional Status Assessment and Feeding Program Tracker',
        'Veterinary Clinic Consultation and Vaccination Records System',
        'Mental Health Screening and Referral Management System',

        // --- Local government ---
        'Barangay Blotter and Case Resolution Tracking System',
        'Senior Citizen Registry and Benefits Availment System',
        'Person with Disability Registry and Assistance Tracking System',
        'Waste Collection Scheduling and Route Monitoring System',
        'Barangay Water Billing and Consumption Monitoring System',
        'Tricycle Franchise and Permit Renewal System',
        'Community Tax Certificate Assessment and Collection System',
        'Barangay Equipment Borrowing and Return Tracking System',
        'Local Business Permit Application and Inspection Workflow System',
        'Peace and Order Incident Reporting and Mapping System',
        'Barangay Assembly Attendance and Resolution Recording System',
        'Pantawid Pamilyang Pilipino Program Beneficiary Monitoring System',
        'Community Feeding Program Beneficiary and Supply Tracker',
        'Local Cultural Heritage Inventory and Preservation System',
        'Barangay Sports League Scheduling and Standings System',

        // --- Small business ---
        'Laundry Shop Order Tracking and Pickup Scheduling System',
        'Barbershop Appointment and Queue Management System',
        'Water Refilling Station Delivery and Route Scheduling System',
        'Printing Shop Job Order and Pricing System',
        'Catering Business Quotation and Event Costing System',
        'Photography Studio Booking and Gallery Delivery System',
        'Rice Retailer Stock and Price Monitoring System',
        'Pawnshop Item Appraisal and Redemption Tracking System',
        'Remittance Center Transaction Logging and Reporting System',
        'Car Rental Reservation and Vehicle Availability System',
        'Dormitory Room Allocation and Utility Billing System',
        'Gym Membership and Session Booking System',
        'Event Venue Reservation and Package Costing System',
        'Funeral Services Arrangement and Payment Tracking System',
        'Hardware Store Credit Ledger and Collection System',
        'Agricultural Supply Store Inventory and Credit System',
        'Fish Catch Recording and Auction Pricing System',
        'Cold Storage Inventory and Spoilage Monitoring System',
        'Bakery Production Planning and Waste Recording System',
        'Food Delivery Rider Assignment and Commission Tracking System',

        // --- Transport and utilities ---
        'Bus Ticketing and Seat Reservation System for Provincial Routes',
        'Jeepney Route and Fare Information System',
        'Parking Space Monitoring and Fee Collection System',
        'Vehicle Maintenance and Repair Job Order System',
        'Electric Cooperative Outage Reporting and Restoration Tracking System',
        'Prepaid Electricity Load Purchase and Meter Monitoring System',
        'Water District Leak Reporting and Repair Dispatch System',
        'Fuel Station Sales and Inventory Reconciliation System',
        'Tricycle Driver Registration and Fare Compliance System',
        'Courier Parcel Tracking and Delivery Confirmation System',

        // --- Public services / misc ---
        'Church Service Scheduling and Member Directory System',
        'Wedding Planning Checklist and Supplier Booking System',
        'Sports Tournament Bracket and Score Recording System',
        'Esports Team Management and Match Scheduling System',
        'Community Choir Practice Scheduling and Repertoire System',
        'Local Museum Artifact Cataloging System',
        'Public Market Stall Rental and Collection System',
        'Fisheries Registration and Vessel Licensing System',
        'Cooperative Member Share Capital Tracking System',
        'School Feeding Menu Planning and Cost Computation System',

        // --- Deliberate near-duplicate resubmissions ---
        // Real archives contain the same idea submitted twice, years apart,
        // with one clause added. These six exist so the duplicate report and
        // the block rule have genuine historical collisions to show.
        'Barangay Resident Profiling and Certificate Issuance System with SMS Notification',
        'Sari-Sari Store Inventory and Sales Monitoring System with Barcode Support',
        'Cooperative Loan Management and Amortization System for Multi-Purpose Cooperatives',
        'Canteen Pre-Ordering and Queue Management System with Payment Integration',
        'Disaster Evacuation Management and Household Registry System for Coastal Barangays',
        'Tourism Information and Booking System for Local Destinations with Interactive Maps',
    ],

    'Web & Mobile Systems' => [
        'Barangay Service Request Portal with Real-Time Status Tracking',
        'Mobile Application for Reporting Street Lighting Failures',
        'Progressive Web App for Public Market Price Comparison',
        'Responsive Alumni Donation Portal with Receipt Generation',
        'Single Page Application for School Announcement Broadcasting',
        'Mobile Field Data Collection App for Community Health Workers',
        'Web Portal for Filing and Tracking Consumer Complaints',
        'Cross-Platform Mobile App for Tricycle Booking',
        'Web-Based Volunteer Registration and Shift Scheduling System',
        'Mobile Application for Lost and Found Reporting on Campus',
        'Real-Time Chat Support Widget for a Cooperative Website',
        'Progressive Web App for Offline Attendance Recording',
        'Web Portal for Scholarship Document Submission and Tracking',
        'Mobile Application for Emergency Contact Broadcasting',
        'Responsive Dashboard for Barangay Officials with Offline Caching',
    ],

    'Data Science & Analytics' => [
        'Sales Forecasting Dashboard for a Retail Cooperative',
        'Student Performance Analytics and At-Risk Learner Identification',
        'Barangay Population and Household Analytics Dashboard',
        'Crop Yield Trend Analysis and Recommendation System',
        'Water Consumption Anomaly Detection for a Local Utility',
        'Customer Feedback Sentiment Summary for a Service Business',
        'Inventory Demand Forecasting for a School Supply Store',
        'Crime Incident Hotspot Mapping and Trend Analysis',
        'Enrollment Projection and Section Planning Tool',
        'Electricity Consumption Benchmarking for Campus Buildings',
        'Dropout Risk Prediction Using Historical Enrollment Records',
        'Rice Production Yield Clustering by Municipality',
        'Patient Visit Frequency Analysis for a Rural Health Unit',
        'Market Basket Analysis for a Sari-Sari Store',
        'Faculty Workload Balance Analysis and Visualization',
    ],

    'Networks & Cybersecurity' => [
        'Network Traffic Monitoring and Intrusion Alert Dashboard',
        'Computer Laboratory Asset and Software License Tracker',
        'Wi-Fi Access Control and Bandwidth Allocation System',
        'File Integrity Monitoring for Shared Office Workstations',
        'Backup Scheduling and Recovery Verification System',
        'Employee Attendance and Biometric Log Integration System',
        'Visitor Logging and Gate Pass Management System',
        'Security Incident Reporting and Response Tracker',
        'Data Privacy Compliance Checklist and Records System',
        'IT Helpdesk Ticketing and Service Level Monitoring System',
        'Smart Classroom Lighting and Air Conditioning Controller',
        'Automated Plant Watering System with Moisture Feedback',
        'Flood Level Sensor Network with SMS Warning',
        'Waste Bin Fill-Level Monitoring and Collection Alert System',
        'Smart Poultry Feeding and Growth Monitoring System',
        'Aquaponics Water Quality Monitoring System',
        'Vehicle Tracking and Route Deviation Alert System',
        'Fire and Smoke Detection Alert System for School Buildings',
        'Solar Panel Output Monitoring and Fault Alert System',
        'Smart Gate Access with Vehicle Plate Recognition',
    ],
];
