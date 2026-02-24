<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Loan Calculator</title>
    <!-- Bootstrap CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <div class="container mt-5">
        <a href="index.php" class="btn btn-primary">Back</a> <br><br>
        <div class="card shadow-lg p-4">
        <h2 class="text-center mb-4">Live Loan Calculator</h2>

            <div class="mb-3">
                <label class="form-label">Loan Amount:</label>
                <input type="number" id="num1" class="form-control" oninput="calculate()" placeholder="Enter loan amount">
            </div>

            <div class="mb-3">
                <label class="form-label">No of Installments:</label>
                <input type="number" id="num2" class="form-control" oninput="calculate()" placeholder="Enter no of installments">
            </div>

            <div class="mb-3">
                <label class="form-label">Holding Share Amount:</label>
                <input type="number" id="extraCharge" class="form-control" oninput="calculate()" placeholder="Enter share amount">
            </div>

            <div class="mb-3">
                <label class="form-label">Old Loan Due:</label>
                <input type="number" id="oldLoanDue" class="form-control" oninput="calculate()" placeholder="Enter old loan due (if any)">
            </div>

            <div class="alert alert-info text-center fw-bold" id="result">Per Month Principal Repaying: </div>
            <div class="alert alert-warning text-center fw-bold" id="loanDetails"></div>
            <div class="alert alert-success text-center fw-bold" id="totalRepayment"></div>
        </div>
    </div>

    <script>
        function calculate() {
            let loanAmount = parseFloat(document.getElementById("num1").value);
            let installments = parseFloat(document.getElementById("num2").value);
            let extraCharge = parseFloat(document.getElementById("extraCharge").value);
            let oldLoanDue = parseFloat(document.getElementById("oldLoanDue").value) || 0;

            let resultDiv = document.getElementById("result");
            let loanDetailsDiv = document.getElementById("loanDetails");
            let totalRepaymentDiv = document.getElementById("totalRepayment");

            if (!isNaN(loanAmount) && !isNaN(installments) && installments !== 0) {
                let perMonthRepayment = loanAmount / installments;
                resultDiv.innerHTML = `Per Month Principal Repaying: ${perMonthRepayment.toFixed(2)}`;
                resultDiv.classList.remove("alert-danger");
                resultDiv.classList.add("alert-info");

                let guaranteeFund = (loanAmount * 0.01).toFixed(2);
                let tenPercentLoan = loanAmount * 0.1;
                let shareAmountDifference = (!isNaN(extraCharge) && extraCharge < tenPercentLoan) ? (tenPercentLoan - extraCharge) : 0;

                let loanDisbursement;
                if (extraCharge < tenPercentLoan) {
                    loanDisbursement = loanAmount - (parseFloat(guaranteeFund) + parseFloat(shareAmountDifference));
                } else {
                    loanDisbursement = loanAmount - parseFloat(guaranteeFund);
                }

                // Subtract Old Loan Due if provided
                loanDisbursement -= oldLoanDue;

                // Total Repayment Calculation (Reducing Balance Method)
                let totalRepayment = 0;
                let remainingLoan = loanAmount;
                let monthlyInterestRate = 0.07 / 12; // 7% annual interest converted to monthly rate

                for (let i = 0; i < installments; i++) {
                    let monthlyInterest = remainingLoan * monthlyInterestRate;
                    let monthlyPayment = perMonthRepayment + monthlyInterest;
                    totalRepayment += monthlyPayment;
                    remainingLoan -= perMonthRepayment;
                }

                loanDetailsDiv.innerHTML = `
                    Gurantee Fund Amount: ${guaranteeFund} <br>
                    Share Amount Difference: ${shareAmountDifference.toFixed(2)} <br>
                    Old Loan Due: ${oldLoanDue.toFixed(2)} <br>
                    <strong>Final Loan Disbursement: ${loanDisbursement.toFixed(2)}</strong>
                `;

                totalRepaymentDiv.innerHTML = `<strong>Total Repayment: ${totalRepayment.toFixed(2)}</strong>`;

            } else {
                resultDiv.innerHTML = "Result: ";
                loanDetailsDiv.innerHTML = "";
                totalRepaymentDiv.innerHTML = "";
            }
        }
    </script>

    <!-- Bootstrap JS (Optional) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
