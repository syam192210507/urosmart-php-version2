import SwiftUI

struct ForgotPasswordView: View {
    @Binding var isPresented: Bool
    @State private var phoneNumber = ""
    @State private var isLoading = false
    @State private var errorMessage: String?
    @State private var showOTPView = false
    @State private var devOtp: String? // For development only
    @State private var showAlert = false
    @State private var alertMessage = ""
    
    @Environment(\.presentationMode) var presentationMode
    
    // Responsive sizing
    private var isSmallDevice: Bool { DeviceType.current.isSmallDevice }
    private var horizontalPadding: CGFloat { ResponsiveSize.shared.horizontalPadding }
    
    var body: some View {
        NavigationStack {
            ZStack {
                // Gradient background matching app style
                LinearGradient(
                    gradient: Gradient(colors: [
                        Color(red: 0.2, green: 0.4, blue: 1.0),
                        Color(red: 0.0, green: 0.8, blue: 0.6)
                    ]),
                    startPoint: .top,
                    endPoint: .bottom
                )
                .ignoresSafeArea()
                
                ScrollView {
                    VStack {
                        Spacer(minLength: isSmallDevice ? 40 : 60)
                        
                        VStack(spacing: isSmallDevice ? 20 : 24) {
                            // Icon
                            ZStack {
                                Circle()
                                    .fill(Color(red: 0.3, green: 0.5, blue: 1.0))
                                    .frame(width: isSmallDevice ? 70 : 80, height: isSmallDevice ? 70 : 80)
                                
                                Image(systemName: "lock.rotation")
                                    .font(.system(size: isSmallDevice ? 34 : 40))
                                    .foregroundColor(.white)
                            }
                            .padding(.top, isSmallDevice ? 20 : 24)
                            
                            // Title and description
                            VStack(spacing: 8) {
                                Text("Forgot Password?")
                                    .font(.system(size: isSmallDevice ? 20 : 22, weight: .semibold))
                                    .foregroundColor(.black)
                                
                                Text("Enter your mobile number and we'll send you an OTP to reset your password")
                                    .font(.system(size: isSmallDevice ? 12 : 14))
                                    .foregroundColor(.gray)
                                    .multilineTextAlignment(.center)
                                    .padding(.horizontal, 8)
                            }
                            
                            // Phone number field
                            VStack(alignment: .leading, spacing: 4) {
                                Text("Phone Number")
                                    .font(.system(size: isSmallDevice ? 11 : 12))
                                    .foregroundColor(.gray)
                                
                                TextField("enter phone number", text: $phoneNumber)
                                    .keyboardType(.phonePad)
                                    .padding(.horizontal, isSmallDevice ? 12 : 16)
                                    .padding(.vertical, isSmallDevice ? 10 : 12)
                                    .background(Color(.systemGray6))
                                    .cornerRadius(8)
                                    .font(.system(size: isSmallDevice ? 13 : 14))
                                    .disableKeyboardAccessory()
                            }
                            .padding(.horizontal, 8)
                            .padding(.top, isSmallDevice ? 8 : 12)
                            
                            // Error message
                            if let errorMessage = errorMessage {
                                Text(errorMessage)
                                    .font(.system(size: isSmallDevice ? 11 : 12))
                                    .foregroundColor(.red)
                                    .multilineTextAlignment(.center)
                                    .padding(.horizontal, 8)
                            }
                            
                            // Send OTP button
                            Button(action: requestReset) {
                                if isLoading {
                                    ProgressView()
                                        .progressViewStyle(CircularProgressViewStyle(tint: .white))
                                } else {
                                    Text("Send OTP")
                                        .font(.system(size: isSmallDevice ? 14 : 16, weight: .medium))
                                        .frame(maxWidth: .infinity)
                                }
                            }
                            .frame(maxWidth: .infinity)
                            .padding(.vertical, isSmallDevice ? 12 : 14)
                            .background(phoneNumber.isEmpty || isLoading ? Color.blue.opacity(0.5) : Color.blue)
                            .foregroundColor(.white)
                            .cornerRadius(8)
                            .padding(.horizontal, 8)
                            .disabled(phoneNumber.isEmpty || isLoading)
                            
                            // Back to login
                            Button(action: {
                                presentationMode.wrappedValue.dismiss()
                            }) {
                                HStack(spacing: 4) {
                                    Image(systemName: "arrow.left")
                                        .font(.system(size: isSmallDevice ? 10 : 11))
                                    Text("Back to Login")
                                }
                                .font(.system(size: isSmallDevice ? 11 : 12))
                                .foregroundColor(.gray)
                            }
                            .padding(.bottom, isSmallDevice ? 24 : 30)
                        }
                        .background(Color.white)
                        .cornerRadius(ResponsiveSize.shared.cardCornerRadius)
                        .padding(.horizontal, horizontalPadding)
                        
                        Spacer(minLength: isSmallDevice ? 40 : 60)
                    }
                }
                .navigationDestination(isPresented: $showOTPView) {
                    OTPVerificationView(phoneNumber: phoneNumber, devOtp: devOtp, isPresented: $isPresented)
                }
            }
            .navigationBarHidden(true)
            .alert(isPresented: $showAlert) {
                Alert(
                    title: Text("Check your email"),
                    message: Text(alertMessage),
                    dismissButton: .default(Text("OK")) {
                        showOTPView = true
                    }
                )
            }
        }
    }
    
    private func requestReset() {
        guard !phoneNumber.isEmpty else { return }
        
        isLoading = true
        errorMessage = nil
        
        Task {
            do {
                let result = try await AuthService.shared.forgotPassword(phoneNumber: phoneNumber)
                
                await MainActor.run {
                    // Check if result is a 6-digit OTP (simple check)
                    if result.count == 6 && Int(result) != nil {
                        devOtp = result
                        // Auto-navigate for convenience in dev
                        DispatchQueue.main.asyncAfter(deadline: .now() + 0.5) {
                            showOTPView = true
                        }
                    } else {
                        // It's a message
                        alertMessage = result
                        showAlert = true
                    }
                    
                    isLoading = false
                }
            } catch {
                await MainActor.run {
                    errorMessage = error.localizedDescription
                    isLoading = false
                }
            }
        }
    }
}

struct ForgotPasswordView_Previews: PreviewProvider {
    static var previews: some View {
        ForgotPasswordView(isPresented: .constant(true))
    }
}
